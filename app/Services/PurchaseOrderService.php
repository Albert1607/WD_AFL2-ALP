<?php

namespace App\Services;

use App\Enums\PurchaseDeliveryStatus;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function __construct(
        private readonly StockService $stockService,
    ) {}

    /**
     * Create a Purchase Order to a supplier enforcing min_order and total_paid <= total_amount.
     *
     * @param  array<int, array{supplier_product_id: int, quantity: int, purchase_price?: float|null}>  $itemsInput
     */
    public function createPurchaseOrder(
        User $admin,
        Supplier $supplier,
        array $itemsInput,
        float $totalPaid = 0,
    ): Purchase {
        return DB::transaction(function () use ($admin, $supplier, $itemsInput, $totalPaid): Purchase {
            if (empty($itemsInput)) {
                throw ValidationException::withMessages([
                    'items' => 'PO harus memiliki minimal 1 item barang.',
                ]);
            }

            $spIds = collect($itemsInput)->pluck('supplier_product_id')->unique()->values();
            $catalog = SupplierProduct::with('product')
                ->where('supplier_id', $supplier->supplier_id)
                ->whereIn('supplier_product_id', $spIds)
                ->get()
                ->keyBy('supplier_product_id');

            $resolved = [];
            $totalAmount = 0.0;

            foreach ($itemsInput as $index => $row) {
                $sp = $catalog->get((int) $row['supplier_product_id']);
                if (! $sp) {
                    throw ValidationException::withMessages([
                        "items.{$index}.supplier_product_id" => 'Produk supplier tidak valid untuk supplier terpilih.',
                    ]);
                }

                $qty = (int) $row['quantity'];
                if ($qty < $sp->min_order) {
                    $name = $sp->product?->name ?? 'Barang';
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "Jumlah pembelian {$name} minimal {$sp->min_order} unit sesuai katalog supplier.",
                    ]);
                }

                $unitPrice = (isset($row['purchase_price']) && $row['purchase_price'] !== '' && $row['purchase_price'] !== null)
                    ? (float) $row['purchase_price']
                    : (float) $sp->purchase_price;

                if ($unitPrice < 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.purchase_price" => 'Harga beli tidak boleh negatif.',
                    ]);
                }

                $subtotal = round($unitPrice * $qty, 2);
                $totalAmount += $subtotal;

                $resolved[] = [
                    'supplier_product_id' => $sp->supplier_product_id,
                    'purchase_price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ];
            }

            if ($totalPaid < 0 || $totalPaid > ($totalAmount + 0.01)) {
                throw ValidationException::withMessages([
                    'total_paid' => 'Total dibayar tidak boleh negatif atau melebihi total nilai PO sebesar Rp '.number_format($totalAmount, 0, ',', '.').'.',
                ]);
            }

            $purchase = Purchase::create([
                'user_id' => $admin->user_id,
                'supplier_id' => $supplier->supplier_id,
                'total_amount' => round($totalAmount, 2),
                'total_paid' => round($totalPaid, 2),
                'delivery_status' => PurchaseDeliveryStatus::Queued,
            ]);

            foreach ($resolved as $item) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->purchase_id,
                    ...$item,
                ]);
            }

            return $purchase->fresh(['supplier', 'user', 'items.supplierProduct.product']);
        });
    }

    /**
     * Update PO delivery status and payment atomically, triggering idempotent stock increment on RECEIVED.
     */
    public function updatePurchase(
        Purchase $purchase,
        User $admin,
        PurchaseDeliveryStatus $newStatus,
        float $newTotalPaid,
    ): Purchase {
        return DB::transaction(function () use ($purchase, $admin, $newStatus, $newTotalPaid): Purchase {
            $locked = Purchase::with(['supplier', 'items.supplierProduct.product.category'])
                ->whereKey($purchase->purchase_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($newTotalPaid < 0 || $newTotalPaid > ((float) $locked->total_amount + 0.01)) {
                throw ValidationException::withMessages([
                    'total_paid' => 'Total dibayar harus antara Rp 0 hingga Rp '.number_format((float) $locked->total_amount, 0, ',', '.').'.',
                ]);
            }

            $previousStatus = $locked->delivery_status;

            if ($previousStatus === PurchaseDeliveryStatus::Received && $newStatus !== PurchaseDeliveryStatus::Received) {
                throw ValidationException::withMessages([
                    'delivery_status' => 'PO yang sudah diterima (RECEIVED) tidak dapat dikembalikan status pengirimannya.',
                ]);
            }

            $locked->total_paid = round($newTotalPaid, 2);
            $locked->delivery_status = $newStatus;
            $locked->save();

            if ($previousStatus !== PurchaseDeliveryStatus::Received && $newStatus === PurchaseDeliveryStatus::Received) {
                $this->stockService->incrementForPurchase($locked, $admin);
            }

            return $locked->fresh(['supplier', 'user', 'items.supplierProduct.product']);
        });
    }
}
