<?php

namespace Tests\Feature;

use App\Enums\PurchaseDeliveryStatus;
use App\Enums\StockLogChangeType;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockLog;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierPurchaseStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_po_validates_min_order_and_total_paid_and_idempotently_increments_stock_on_received(): void
    {
        $admin = User::factory()->admin()->create();
        $supplier = Supplier::factory()->create(['name' => 'CV Sumber Jaya']);
        $product = Product::factory()->goods()->create(['stock_quantity' => 4, 'min_stock' => 5]);
        $sp = SupplierProduct::factory()->create([
            'supplier_id' => $supplier->supplier_id,
            'product_id' => $product->product_id,
            'purchase_price' => 40000,
            'min_order' => 10,
        ]);

        // Below min_order rejected
        $this->actingAs($admin)->post(route('admin.purchases.store'), [
            'supplier_id' => $supplier->supplier_id,
            'total_paid' => 0,
            'items' => [['supplier_product_id' => $sp->supplier_product_id, 'quantity' => 5]],
        ])->assertSessionHasErrors('items.0.quantity');

        // total_paid > total_amount rejected
        $this->actingAs($admin)->post(route('admin.purchases.store'), [
            'supplier_id' => $supplier->supplier_id,
            'total_paid' => 9999999,
            'items' => [['supplier_product_id' => $sp->supplier_product_id, 'quantity' => 10]],
        ])->assertSessionHasErrors('total_paid');

        // Valid PO created (10 x 40.000 = 400.000)
        $this->actingAs($admin)->post(route('admin.purchases.store'), [
            'supplier_id' => $supplier->supplier_id,
            'total_paid' => 200000,
            'items' => [['supplier_product_id' => $sp->supplier_product_id, 'quantity' => 10]],
        ])->assertRedirect();

        $purchase = Purchase::firstOrFail();
        $this->assertSame('400000.00', $purchase->total_amount);
        $this->assertSame(4, $product->fresh()->stock_quantity);

        // Transition to RECEIVED -> stock increments +10 and logs PURCHASE
        $this->actingAs($admin)->put(route('admin.purchases.update', $purchase), [
            'delivery_status' => PurchaseDeliveryStatus::Received->value,
            'total_paid' => 400000,
        ])->assertRedirect(route('admin.purchases.show', $purchase));

        $this->assertSame(14, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_logs', [
            'product_id' => $product->product_id,
            'change_type' => StockLogChangeType::Purchase->value,
            'stock_before' => 4,
            'stock_after' => 14,
        ]);

        // Updating payment/saving again while already RECEIVED does NOT double-increment stock!
        $this->actingAs($admin)->put(route('admin.purchases.update', $purchase), [
            'delivery_status' => PurchaseDeliveryStatus::Received->value,
            'total_paid' => 400000,
        ])->assertRedirect(route('admin.purchases.show', $purchase));

        $this->assertSame(14, $product->fresh()->stock_quantity);
        $this->assertSame(1, StockLog::where('product_id', $product->product_id)->count());
    }

    public function test_admin_can_record_manual_stock_opname_with_audit_log(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->goods()->create(['stock_quantity' => 12]);

        $this->actingAs($admin)->post(route('admin.stock-logs.adjust'), [
            'product_id' => $product->product_id,
            'change_type' => StockLogChangeType::Opname->value,
            'stock_after' => 10,
            'notes' => 'Hasil opname fisik akhir bulan',
        ])->assertRedirect(route('admin.stock-logs.index'));

        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_logs', [
            'product_id' => $product->product_id,
            'user_id' => $admin->user_id,
            'change_type' => StockLogChangeType::Opname->value,
            'stock_before' => 12,
            'stock_after' => 10,
        ]);
    }
}
