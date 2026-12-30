<?php

namespace App\Http\Controllers\Portal;

use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\PredictionService;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request, PredictionService $predictionService, WhatsAppLinkBuilder $whatsApp): View|RedirectResponse
    {
        if ($request->user()->isMitra()) {
            return $this->mitraDashboard($request, $predictionService, $whatsApp);
        }

        return $this->clientDashboard($request, $predictionService, $whatsApp);
    }

    public function clientDashboard(Request $request, PredictionService $predictionService, WhatsAppLinkBuilder $whatsApp): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->isMitra()) {
            return redirect()->route('portal.mitra.dashboard');
        }

        $selectedVehicleId = $request->integer('vehicle_id') ?: null;

        $vehicles = $user->vehicles()
            ->with('vehicleModel.brand')
            ->orderBy('vehicle_id')
            ->get();

        $activeOrder = $user->sales()
            ->with(['vehicle.vehicleModel.brand', 'items.product', 'payments'])
            ->whereIn('status', [SaleStatus::Booking, SaleStatus::Queued, SaleStatus::InProgress])
            ->latest('created_at')
            ->first();

        $ordersQuery = $user->sales()
            ->with(['vehicle.vehicleModel.brand', 'items.product', 'payments', 'testimonial'])
            ->latest('created_at');

        if ($selectedVehicleId) {
            $ordersQuery->where('vehicle_id', $selectedVehicleId);
        }

        $orders = $ordersQuery->paginate(8)->withQueryString();
        $completedCount = $user->sales()->where('status', SaleStatus::Completed)->count();
        $reminders = $predictionService->upcomingServiceReminders($user, 3);
        $csWaUrl = $whatsApp->bookingConsultation($user->name);

        return view('portal.client-dashboard', compact(
            'user',
            'vehicles',
            'selectedVehicleId',
            'activeOrder',
            'orders',
            'completedCount',
            'reminders',
            'csWaUrl',
        ));
    }

    public function mitraDashboard(Request $request, PredictionService $predictionService, WhatsAppLinkBuilder $whatsApp): View|RedirectResponse
    {
        $user = $request->user();
        if (! $user->isMitra()) {
            return redirect()->route('portal.client.dashboard');
        }

        $selectedVehicleId = $request->integer('vehicle_id') ?: null;

        $vehicles = $user->vehicles()
            ->with('vehicleModel.brand')
            ->orderBy('vehicle_id')
            ->get();

        $activeOrders = $user->sales()
            ->with(['vehicle.vehicleModel.brand', 'items.product', 'payments'])
            ->whereIn('status', [SaleStatus::Booking, SaleStatus::Queued, SaleStatus::InProgress])
            ->latest('created_at')
            ->get();

        $activeOrder = $activeOrders->first();

        // Monthly Corporate Billing KPIs (current month, excluding cancelled)
        $monthlySales = $user->sales()
            ->with('payments')
            ->where('status', '!=', SaleStatus::Cancelled)
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->get();

        $monthlyTotal = (float) $monthlySales->sum('total_amount');
        $monthlyPaid = (float) $monthlySales->sum(fn (Sale $s): float => (float) $s->payments->where('status', PaymentStatus::Verified)->sum('amount'));
        $monthlyReceivable = max(0.0, round($monthlyTotal - $monthlyPaid, 2));

        $ordersQuery = $user->sales()
            ->with(['vehicle.vehicleModel.brand', 'items.product', 'payments', 'testimonial'])
            ->latest('created_at');

        if ($selectedVehicleId) {
            $ordersQuery->where('vehicle_id', $selectedVehicleId);
        }

        $orders = $ordersQuery->paginate(10)->withQueryString();
        $reminders = $predictionService->upcomingServiceReminders($user, 6);
        $csWaUrl = $whatsApp->bookingConsultation($user->displayCompanyOrName());

        return view('portal.mitra-dashboard', compact(
            'user',
            'vehicles',
            'selectedVehicleId',
            'activeOrder',
            'activeOrders',
            'monthlyTotal',
            'monthlyPaid',
            'monthlyReceivable',
            'orders',
            'reminders',
            'csWaUrl',
        ));
    }

    public function show(Sale $sale, WhatsAppLinkBuilder $whatsApp): View
    {
        Gate::authorize('view', $sale);

        $sale->load(['vehicle.vehicleModel.brand', 'items.product.category', 'payments.verifier', 'testimonial', 'cashier']);

        $latestPayment = $sale->payments->sortByDesc('created_at')->first();
        $waConfirmUrl = $latestPayment
            ? $whatsApp->customerPaymentConfirmation($sale, $latestPayment)
            : $whatsApp->bookingConsultation($sale->customer?->displayCompanyOrName(), $sale->vehicle?->license_plate);

        return view('portal.orders.show', compact('sale', 'waConfirmUrl'));
    }
}
