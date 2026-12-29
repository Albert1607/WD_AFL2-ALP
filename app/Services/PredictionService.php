<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SupplierProduct;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PredictionService
{
    public function __construct(
        private readonly WhatsAppLinkBuilder $whatsApp,
    ) {}

    /**
     * W-11: Compute upcoming periodic service reminders per vehicle from latest completed sale.
     *
     * @return Collection<int, array{
     *     sale: Sale,
     *     days_remaining: int,
     *     is_overdue: bool,
     *     is_due_soon: bool,
     *     wa_url: string
     * }>
     */
    public function upcomingServiceReminders(?User $customer = null, int $limit = 10): Collection
    {
        $query = Sale::with(['customer', 'vehicle.vehicleModel.brand', 'items.product'])
            ->where('status', SaleStatus::Completed)
            ->whereNotNull('vehicle_id')
            ->whereNotNull('next_service_estimate');

        if ($customer) {
            $query->where('customer_id', $customer->user_id);
        }

        $completedSales = $query
            ->orderByDesc('service_completed_at')
            ->orderByDesc('sale_id')
            ->get();

        // Keep only the most recent completed service per vehicle
        $latestPerVehicle = $completedSales->unique('vehicle_id');
        $today = now()->startOfDay();

        return $latestPerVehicle
            ->map(function (Sale $sale) use ($today): array {
                $daysRemaining = (int) $today->diffInDays($sale->next_service_estimate->startOfDay(), false);

                return [
                    'sale' => $sale,
                    'days_remaining' => $daysRemaining,
                    'is_overdue' => $daysRemaining < 0,
                    'is_due_soon' => $daysRemaining >= 0 && $daysRemaining <= 14,
                    'wa_url' => $this->whatsApp->serviceReminderUrl($sale),
                ];
            })
            ->sortBy('days_remaining')
            ->take($limit)
            ->values();
    }

    /**
     * W-14: Analyze 30-day burn-rate for all active GOODS items and recommend cheapest supplier.
     *
     * @return Collection<int, array{
     *     product: Product,
     *     sold_30d: int,
     *     daily_burn_rate: float,
     *     estimated_days_left: int|null,
     *     is_critical: bool,
     *     cheapest_supplier_product: SupplierProduct|null
     * }>
     */
    public function stockoutPredictions(bool $onlyCritical = false): Collection
    {
        $since = now()->subDays(30);

        $usageMap = DB::table('sale_items')
            ->join('sales', 'sales.sale_id', '=', 'sale_items.sale_id')
            ->whereIn('sales.status', [SaleStatus::InProgress->value, SaleStatus::Completed->value])
            ->whereRaw('COALESCE(sales.service_started_at, sales.created_at) >= ?', [$since])
            ->groupBy('sale_items.product_id')
            ->selectRaw('sale_items.product_id, SUM(sale_items.quantity) as total_sold')
            ->pluck('total_sold', 'product_id');

        $goods = Product::goods()
            ->with([
                'category',
                'brand',
                'supplierProducts' => fn ($q) => $q->whereHas('supplier', fn ($s) => $s->whereNull('deleted_at'))
                    ->with('supplier')
                    ->orderBy('purchase_price'),
            ])
            ->orderBy('name')
            ->get();

        $predictions = $goods->map(function (Product $product) use ($usageMap): array {
            $sold30d = (int) ($usageMap[$product->product_id] ?? 0);
            $dailyBurnRate = round($sold30d / 30, 2);
            $estimatedDaysLeft = $dailyBurnRate > 0
                ? (int) floor($product->stock_quantity / $dailyBurnRate)
                : null;

            $isBelowMin = $product->stock_quantity <= $product->min_stock;
            $isRunningOutSoon = $estimatedDaysLeft !== null && $estimatedDaysLeft <= 14;
            $isCritical = $isBelowMin || $isRunningOutSoon;

            return [
                'product' => $product,
                'sold_30d' => $sold30d,
                'daily_burn_rate' => $dailyBurnRate,
                'estimated_days_left' => $estimatedDaysLeft,
                'is_critical' => $isCritical,
                'cheapest_supplier_product' => $product->supplierProducts->first(),
            ];
        });

        if ($onlyCritical) {
            $predictions = $predictions->filter(fn (array $row): bool => $row['is_critical']);
        }

        return $predictions
            ->sortBy([
                ['is_critical', 'desc'],
                fn (array $a, array $b): int => ($a['estimated_days_left'] ?? 999999) <=> ($b['estimated_days_left'] ?? 999999),
            ])
            ->values();
    }
}
