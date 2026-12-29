<?php

namespace App\Http\Controllers\Portal;

use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\PredictionService;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request, PredictionService $predictionService, WhatsAppLinkBuilder $whatsApp): View
    {
        $user = $request->user();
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

        $orders = $ordersQuery->paginate(10)->withQueryString();
        $reminders = $predictionService->upcomingServiceReminders($user, 5);
        $csWaUrl = $whatsApp->bookingConsultation($user->name);

        return view('portal.orders.index', compact(
            'vehicles',
            'selectedVehicleId',
            'activeOrder',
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
            : $whatsApp->bookingConsultation($sale->customer?->name, $sale->vehicle?->license_plate);

        return view('portal.orders.show', compact('sale', 'waConfirmUrl'));
    }
}
