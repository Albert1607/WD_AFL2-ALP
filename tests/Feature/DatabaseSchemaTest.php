<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockLog;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_fifteen_erd_tables_exist_and_seed_cleanly(): void
    {
        $expectedTables = [
            'users',
            'brands',
            'vehicle_models',
            'vehicles',
            'product_categories',
            'products',
            'stock_logs',
            'sales',
            'sale_items',
            'payments',
            'testimonials',
            'suppliers',
            'supplier_products',
            'purchases',
            'purchase_items',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }

        $this->seed();

        $this->assertGreaterThanOrEqual(2, User::admins()->count());
        $this->assertGreaterThanOrEqual(2, User::customers()->count());
        $this->assertSame(10, Brand::count());
        $this->assertGreaterThanOrEqual(10, VehicleModel::count());
        $this->assertGreaterThanOrEqual(10, Vehicle::count());
        $this->assertSame(7, ProductCategory::count());
        $this->assertSame(20, Product::count());
        $this->assertGreaterThan(0, StockLog::count());
        $this->assertGreaterThanOrEqual(12, Sale::count());
        $this->assertGreaterThan(0, SaleItem::count());
        $this->assertGreaterThan(0, Payment::count());
        $this->assertSame(10, Testimonial::count());
        $this->assertSame(3, Supplier::count());
        $this->assertGreaterThan(0, SupplierProduct::count());
        $this->assertGreaterThanOrEqual(2, Purchase::count());
        $this->assertGreaterThan(0, PurchaseItem::count());
    }

    public function test_soft_deleted_master_records_preserve_historical_relations(): void
    {
        $customer = User::factory()->customer()->create(['name' => 'PT Arsip Lama']);
        $vehicle = Vehicle::factory()->create(['user_id' => $customer->user_id]);
        $product = Product::factory()->goods()->create(['name' => 'Oli Arsip']);
        $supplier = Supplier::factory()->create(['name' => 'Supplier Arsip']);
        $sp = SupplierProduct::factory()->create([
            'supplier_id' => $supplier->supplier_id,
            'product_id' => $product->product_id,
        ]);

        $sale = Sale::factory()->completed()->create([
            'customer_id' => $customer->user_id,
            'vehicle_id' => $vehicle->vehicle_id,
        ]);
        $saleItem = SaleItem::factory()->create([
            'sale_id' => $sale->sale_id,
            'product_id' => $product->product_id,
        ]);
        $purchase = Purchase::factory()->create([
            'supplier_id' => $supplier->supplier_id,
        ]);
        $purchaseItem = PurchaseItem::factory()->create([
            'purchase_id' => $purchase->purchase_id,
            'supplier_product_id' => $sp->supplier_product_id,
        ]);

        $customer->delete();
        $vehicle->delete();
        $product->delete();
        $supplier->delete();

        $sale->refresh();
        $saleItem->refresh();
        $purchase->refresh();
        $purchaseItem->refresh();

        $this->assertSame('PT Arsip Lama', $sale->customer?->name);
        $this->assertSame($vehicle->license_plate, $sale->vehicle?->license_plate);
        $this->assertSame('Oli Arsip', $saleItem->product?->name);
        $this->assertSame('Supplier Arsip', $purchase->supplier?->name);
        $this->assertSame('Oli Arsip', $purchaseItem->supplierProduct?->product?->name);
    }

    public function test_user_role_cannot_be_mass_assigned(): void
    {
        $user = User::create([
            'name' => 'Regular Customer',
            'username' => 'regular-customer',
            'password' => 'secret123',
            'role' => UserRole::Admin->value,
        ]);

        $this->assertSame(UserRole::Customer, $user->fresh()->role);
        $this->assertFalse($user->fresh()->isAdmin());
    }
}
