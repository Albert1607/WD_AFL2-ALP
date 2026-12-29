<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly PaymentService $paymentService,
    ) {}

    /**
     * Create a new self-service online booking by a corporate partner customer.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $itemsInput
     */
    public function createCustomerBooking(
        User $customer,
        Vehicle $vehicle,
        array $itemsInput,
        string $bookingDate,
        ?string $complaint = null,
    ): Sale {
        return DB::transaction(function () use ($customer, $vehicle, $itemsInput, $bookingDate, $complaint): Sale {
            if ($vehicle->user_id !== $customer->user_id) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'Kendaraan yang dipilih bukan milik akun Anda.',
                ]);
            }

            $sale = Sale::create([
                'customer_id' => $customer->user_id,
                'cashier_id' => null,
                'vehicle_id' => $vehicle->vehicle_id,
                'status' => SaleStatus::Booking,
                'booking_date' => $bookingDate,
                'complaint' => $complaint,
                'total_amount' => 0,
            ]);

            $this->attachItems($sale, $itemsInput, allowCustomPrice: false);
            $this->recalculateTotal($sale);

            return $sale->fresh(['items.product', 'vehicle.vehicleModel.brand', 'customer']);
        });
    }

    /**
     * Create a walk-in POS sale or direct order by Admin.
     *
     * @param  array<int, array{product_id: int, quantity: int, unit_price?: float|null}>  $itemsInput
     * @param  array{type: PaymentType, method: PaymentMethod, amount: float, notes?: string|null}|null  $initialPayment
     */
    public function createWalkInSale(
        User $admin,
        User $customer,
        ?Vehicle $vehicle,
        array $itemsInput,
        SaleStatus $initialStatus,
        ?int $mileage = null,
        ?string $complaint = null,
        ?array $initialPayment = null,
    ): Sale {
        return DB::transaction(function () use (
            $admin,
            $customer,
            $vehicle,
            $itemsInput,
            $initialStatus,
            $mileage,
            $complaint,
            $initialPayment
        ): Sale {
            if ($vehicle && $vehicle->user_id !== $customer->user_id) {
                throw ValidationException::withMessages([
                    'vehicle_id' => 'Kendaraan yang dipilih tidak sesuai dengan pelanggan terpilih.',
                ]);
            }

            if (in_array($initialStatus, [SaleStatus::Queued, SaleStatus::InProgress, SaleStatus::Completed], true) && ! $initialPayment) {
                throw ValidationException::withMessages([
                    'payment_amount' => 'Pengerjaan layanan hanya dapat dimulai setelah deposit atau pelunasan dicatat.',
                ]);
            }

            $sale = Sale::create([
                'customer_id' => $customer->user_id,
                'cashier_id' => $admin->user_id,
                'vehicle_id' => $vehicle?->vehicle_id,
                'status' => SaleStatus::Booking,
                'booking_date' => now()->toDateString(),
                'complaint' => $complaint,
                'total_amount' => 0,
                'service_mileage' => $mileage,
            ]);

            $this->attachItems($sale, $itemsInput, allowCustomPrice: true);
            $this->recalculateTotal($sale);

            if ($initialPayment) {
                $this->paymentService->recordAdminPayment(
                    sale: $sale,
                    admin: $admin,
                    type: $initialPayment['type'],
                    method: $initialPayment['method'],
                    amount: (float) $initialPayment['amount'],
                    notes: $initialPayment['notes'] ?? null,
                );
            }

            if ($initialStatus !== SaleStatus::Booking) {
                $sale = $this->updateStatus($sale->fresh(), $admin, $initialStatus, $mileage);
            }

            return $sale->fresh(['items.product', 'payments', 'vehicle.vehicleModel.brand', 'customer']);
        });
    }

    /**
     * Add additional services or sparepart items to an existing active sale.
     *
     * @param  array<int, array{product_id: int, quantity: int, unit_price?: float|null}>  $itemsInput
     */
    public function addItemsToActiveSale(Sale $sale, User $admin, array $itemsInput): Sale
    {
        return DB::transaction(function () use ($sale, $admin, $itemsInput): Sale {
            $lockedSale = Sale::whereKey($sale->sale_id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedSale->status, [SaleStatus::Completed, SaleStatus::Cancelled], true)) {
                throw ValidationException::withMessages([
                    'items' => 'Item tidak dapat ditambahkan pada transaksi yang sudah selesai atau dibatalkan.',
                ]);
            }

            $newItems = $this->attachItems($lockedSale, $itemsInput, allowCustomPrice: true);
            $this->recalculateTotal($lockedSale);

            if ($lockedSale->status === SaleStatus::InProgress) {
                $this->stockService->deductForSale($lockedSale, $admin, $newItems);
            }

            return $lockedSale->fresh(['items.product', 'payments']);
        });
    }

    /**
     * Transition a sale's workflow status atomically with stock & predictive service rules.
     */
    public function updateStatus(Sale $sale, User $admin, SaleStatus $newStatus, ?int $mileage = null): Sale
    {
        return DB::transaction(function () use ($sale, $admin, $newStatus, $mileage): Sale {
            $lockedSale = Sale::with(['items.product.category', 'payments'])
                ->whereKey($sale->sale_id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousStatus = $lockedSale->status;

            if (in_array($previousStatus, [SaleStatus::Completed, SaleStatus::Cancelled], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Status transaksi yang sudah selesai atau dibatalkan tidak dapat diubah lagi.',
                ]);
            }

            if (in_array($newStatus, [SaleStatus::Queued, SaleStatus::InProgress, SaleStatus::Completed], true)) {
                if (! $lockedSale->hasVerifiedPayment()) {
                    throw ValidationException::withMessages([
                        'status' => 'Pengerjaan hanya dapat dilanjutkan setelah ada pembayaran deposit atau pelunasan terverifikasi.',
                    ]);
                }
            }

            $lockedSale->cashier_id ??= $admin->user_id;

            if ($mileage !== null) {
                $lockedSale->service_mileage = $mileage;
            }

            if ($newStatus === SaleStatus::InProgress && $previousStatus !== SaleStatus::InProgress) {
                $lockedSale->service_started_at ??= now();
                $this->stockService->deductForSale($lockedSale, $admin);
            }

            if ($newStatus === SaleStatus::Completed) {
                if ($previousStatus !== SaleStatus::InProgress) {
                    $lockedSale->service_started_at ??= now();
                    $this->stockService->deductForSale($lockedSale, $admin);
                }

                $completedAt = now();
                $lockedSale->service_completed_at = $completedAt;
                $lockedSale->next_service_estimate = $this->calculateNextServiceEstimate($lockedSale, $completedAt);
            }

            if ($newStatus === SaleStatus::Cancelled && $previousStatus === SaleStatus::InProgress) {
                $this->stockService->restoreForCancelledSale($lockedSale, $admin);
            }

            $lockedSale->status = $newStatus;
            $lockedSale->save();

            return $lockedSale->fresh(['items.product.category', 'payments', 'vehicle.vehicleModel.brand', 'customer']);
        });
    }

    /**
     * @param  array<int, array{product_id: int, quantity: int, unit_price?: float|null}>  $itemsInput
     * @return Collection<int, SaleItem>
     */
    private function attachItems(Sale $sale, array $itemsInput, bool $allowCustomPrice): Collection
    {
        if (empty($itemsInput)) {
            throw ValidationException::withMessages([
                'items' => 'Minimal harus memilih 1 layanan atau sparepart.',
            ]);
        }

        $productIds = collect($itemsInput)->pluck('product_id')->unique()->values();
        $products = Product::with('category')->whereIn('product_id', $productIds)->get()->keyBy('product_id');

        $created = collect();

        foreach ($itemsInput as $row) {
            $product = $products->get((int) $row['product_id']);
            if (! $product) {
                throw ValidationException::withMessages([
                    'items' => 'Produk/jasa yang dipilih tidak ditemukan.',
                ]);
            }

            $quantity = (int) $row['quantity'];
            if ($quantity <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'Jumlah item harus lebih dari 0.',
                ]);
            }

            $unitPrice = ($allowCustomPrice && isset($row['unit_price']) && $row['unit_price'] !== '' && $row['unit_price'] !== null)
                ? (float) $row['unit_price']
                : $product->effectivePrice();

            $created->push(SaleItem::create([
                'sale_id' => $sale->sale_id,
                'product_id' => $product->product_id,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'subtotal' => round($unitPrice * $quantity, 2),
            ]));
        }

        return $created;
    }

    private function recalculateTotal(Sale $sale): void
    {
        $sale->total_amount = (float) $sale->items()->sum('subtotal');
        $sale->save();
    }

    private function calculateNextServiceEstimate(Sale $sale, Carbon $completedAt): ?string
    {
        if (! $sale->vehicle_id) {
            return null;
        }

        $intervals = $sale->items
            ->map(fn (SaleItem $item): ?int => $item->product?->service_interval_days)
            ->filter(fn (?int $days): bool => $days !== null && $days > 0);

        if ($intervals->isEmpty()) {
            return null;
        }

        return $completedAt->copy()->addDays((int) $intervals->min())->toDateString();
    }
}
