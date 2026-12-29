<?php

namespace Tests\Feature;

use App\Enums\SaleStatus;
use App\Exports\SalesReportExport;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\User;
use App\Services\PredictionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class PredictionDashboardReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_burn_rate_prediction_calculates_days_left_and_selects_cheapest_active_supplier(): void
    {
        $product = Product::factory()->goods()->create([
            'name' => 'Filter Oli Toyota',
            'stock_quantity' => 6,
            'min_stock' => 5,
        ]);

        // 30 units sold in the last 30 days => burn rate = 1.0/day => 6 days left (critical!)
        $sale = Sale::factory()->completed()->create([
            'status' => SaleStatus::Completed,
            'service_started_at' => now()->subDays(5),
        ]);
        SaleItem::factory()->create([
            'sale_id' => $sale->sale_id,
            'product_id' => $product->product_id,
            'quantity' => 30,
        ]);

        $deletedCheapSupplier = Supplier::factory()->create(['name' => 'Supplier Arsip Murah']);
        $cheapSupplier = Supplier::factory()->create(['name' => 'CV Sumber Jaya']);
        $expensiveSupplier = Supplier::factory()->create(['name' => 'PT Mahal']);

        SupplierProduct::factory()->create([
            'supplier_id' => $deletedCheapSupplier->supplier_id,
            'product_id' => $product->product_id,
            'purchase_price' => 10000,
        ]);
        $deletedCheapSupplier->delete();

        SupplierProduct::factory()->create([
            'supplier_id' => $cheapSupplier->supplier_id,
            'product_id' => $product->product_id,
            'purchase_price' => 42000,
        ]);
        SupplierProduct::factory()->create([
            'supplier_id' => $expensiveSupplier->supplier_id,
            'product_id' => $product->product_id,
            'purchase_price' => 55000,
        ]);

        /** @var PredictionService $service */
        $service = app(PredictionService::class);
        $prediction = $service->stockoutPredictions()->firstWhere('product.product_id', $product->product_id);

        $this->assertNotNull($prediction);
        $this->assertSame(30, $prediction['sold_30d']);
        $this->assertEquals(1.0, $prediction['daily_burn_rate']);
        $this->assertSame(6, $prediction['estimated_days_left']);
        $this->assertTrue($prediction['is_critical']);
        $this->assertSame('CV Sumber Jaya', $prediction['cheapest_supplier_product']?->supplier?->name);
    }

    public function test_admin_dashboard_and_sales_report_page_render_cleanly(): void
    {
        $this->seed();
        $admin = User::where('username', 'admin@kardiputramotor.com')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Operasional')
            ->assertSee('Rekomendasi Restock Sparepart')
            ->assertSee('Export Laporan Harian (.xlsx)');

        $this->actingAs($admin)
            ->get(route('admin.reports.sales', ['mode' => 'monthly', 'month' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee('Laporan Penjualan');
    }

    public function test_admin_can_export_sales_report_to_excel_xlsx(): void
    {
        $this->seed();
        $admin = User::where('username', 'admin@kardiputramotor.com')->firstOrFail();
        $today = now()->toDateString();

        // 1. Fake check for export class & filename
        Excel::fake();
        $this->actingAs($admin)
            ->get(route('admin.reports.sales.export', ['mode' => 'daily', 'date' => $today]))
            ->assertOk();

        Excel::assertDownloaded("laporan-penjualan-kpm-{$today}.xlsx", function (SalesReportExport $export): bool {
            return count($export->sheets()) === 2;
        });
    }

    public function test_admin_real_excel_export_streams_valid_xlsx_binary(): void
    {
        $this->seed();
        $admin = User::where('username', 'admin@kardiputramotor.com')->firstOrFail();

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.sales.export', ['mode' => 'monthly', 'month' => now()->format('Y-m')]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
