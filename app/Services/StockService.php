<?php

namespace App\Services;

use App\Enums\StockLogChangeType;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockLog;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Atomically deduct stock for GOODS items in a sale and write audit logs.
     *
     * @param  Collection<int, SaleItem>|null  $items
     */
    public function deductForSale(Sale $sale, User $actor, ?Collection $items = null): void
    {
        DB::transaction(function () use ($sale, $actor, $items): void {
            $saleItems = $items ?? $sale->items()->with('product.category')->get();

            foreach ($saleItems as $saleItem) {
                /** @var Product|null $product */
                $product = Product::withTrashed()
                    ->with('category')
                    ->whereKey($saleItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $product || ! $product->isGoods()) {
                    continue;
                }

                if ($product->stock_quantity < $saleItem->quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak mencukupi (tersedia {$product->stock_quantity}, dibutuhkan {$saleItem->quantity}).",
                    ]);
                }

                $before = $product->stock_quantity;
                $after = $before - $saleItem->quantity;

                $product->stock_quantity = $after;
                $product->save();

                StockLog::create([
                    'product_id' => $product->product_id,
                    'user_id' => $actor->user_id,
                    'change_type' => StockLogChangeType::Sale,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'notes' => "Penjualan {$sale->orderCode()}",
                    'created_at' => now(),
                ]);
            }
        });
    }

    /**
     * Atomically restore stock when an IN_PROGRESS sale is cancelled.
     */
    public function restoreForCancelledSale(Sale $sale, User $actor): void
    {
        DB::transaction(function () use ($sale, $actor): void {
            $saleItems = $sale->items()->with('product.category')->get();

            foreach ($saleItems as $saleItem) {
                $product = Product::withTrashed()
                    ->with('category')
                    ->whereKey($saleItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $product || ! $product->isGoods()) {
                    continue;
                }

                $before = $product->stock_quantity;
                $after = $before + $saleItem->quantity;

                $product->stock_quantity = $after;
                $product->save();

                StockLog::create([
                    'product_id' => $product->product_id,
                    'user_id' => $actor->user_id,
                    'change_type' => StockLogChangeType::Other,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'notes' => "Pengembalian stok pembatalan {$sale->orderCode()}",
                    'created_at' => now(),
                ]);
            }
        });
    }

    /**
     * Atomically increment stock upon receiving a supplier Purchase Order.
     */
    public function incrementForPurchase(Purchase $purchase, User $actor): void
    {
        DB::transaction(function () use ($purchase, $actor): void {
            $purchase->loadMissing(['supplier', 'items.supplierProduct.product.category']);

            foreach ($purchase->items as $purchaseItem) {
                $productId = $purchaseItem->supplierProduct?->product_id;
                if (! $productId) {
                    continue;
                }

                $product = Product::withTrashed()
                    ->with('category')
                    ->whereKey($productId)
                    ->lockForUpdate()
                    ->first();

                if (! $product || ! $product->isGoods()) {
                    continue;
                }

                $before = $product->stock_quantity;
                $after = $before + $purchaseItem->quantity;

                $product->stock_quantity = $after;
                $product->save();

                StockLog::create([
                    'product_id' => $product->product_id,
                    'user_id' => $actor->user_id,
                    'change_type' => StockLogChangeType::Purchase,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'notes' => "Penerimaan {$purchase->poCode()} dari ".($purchase->supplier?->name ?? 'Supplier'),
                    'created_at' => now(),
                ]);
            }
        });
    }

    /**
     * Record manual stock opname or other inventory adjustment atomically.
     */
    public function adjustManually(
        Product $product,
        int $newQuantity,
        StockLogChangeType $changeType,
        User $actor,
        ?string $notes = null,
    ): StockLog {
        return DB::transaction(function () use ($product, $newQuantity, $changeType, $actor, $notes): StockLog {
            $locked = Product::with('category')
                ->whereKey($product->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isGoods()) {
                throw ValidationException::withMessages([
                    'product_id' => 'Penyesuaian stok hanya berlaku untuk produk bertipe GOODS.',
                ]);
            }

            if ($newQuantity < 0) {
                throw ValidationException::withMessages([
                    'stock_after' => 'Stok tidak boleh bernilai negatif.',
                ]);
            }

            $before = $locked->stock_quantity;
            $locked->stock_quantity = $newQuantity;
            $locked->save();

            return StockLog::create([
                'product_id' => $locked->product_id,
                'user_id' => $actor->user_id,
                'change_type' => $changeType,
                'stock_before' => $before,
                'stock_after' => $newQuantity,
                'notes' => $notes ?: "Penyesuaian {$changeType->label()}",
                'created_at' => now(),
            ]);
        });
    }
}
