<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Sale;
use App\Services\PredictionService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(PredictionService $predictionService): View
    {
        $today = today();

        $todayVerifiedPayments = Payment::where('status', PaymentStatus::Verified)
            ->whereDate('verified_at', $today)
            ->get();

        $todayRevenue = (float) $todayVerifiedPayments->sum('amount');
        $todayVerifiedCount = $todayVerifiedPayments->count();

        $queuedCount = Sale::where('status', SaleStatus::Queued)->count();
        $inProgressCount = Sale::where('status', SaleStatus::InProgress)->count();
        $activeVehiclesCount = $queuedCount + $inProgressCount;

        $pendingPaymentsCount = Payment::where('status', PaymentStatus::Pending)->count();

        $stockPredictions = $predictionService->stockoutPredictions();
        $criticalStockItems = $stockPredictions->where('is_critical', true)->values();
        $upcomingReminders = $predictionService->upcomingServiceReminders(null, 6);

        $recentSales = Sale::with(['customer', 'vehicle.vehicleModel.brand', 'payments'])
            ->latest('created_at')
            ->limit(6)
            ->get();

        return view('admin.dashboard', compact(
            'todayRevenue',
            'todayVerifiedCount',
            'queuedCount',
            'inProgressCount',
            'activeVehiclesCount',
            'pendingPaymentsCount',
            'stockPredictions',
            'criticalStockItems',
            'upcomingReminders',
            'recentSales',
        ));
    }
}
