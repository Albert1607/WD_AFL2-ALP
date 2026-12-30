<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Vehicle;
use App\Rules\TurnstileToken;
use App\Services\SaleService;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function create(Request $request, WhatsAppLinkBuilder $whatsApp): View
    {
        $user = $request->user();
        $vehicles = $user->vehicles()->with('vehicleModel.brand')->orderBy('vehicle_id')->get();
        $products = Product::with(['category', 'brand'])->orderBy('product_category_id')->orderBy('name')->get();
        $preselectedVehicleId = $request->integer('vehicle_id') ?: null;
        $preselectedProductId = $request->integer('product_id') ?: null;
        $csWaUrl = $whatsApp->bookingConsultation($user->name);

        return view('portal.bookings.create', compact(
            'vehicles',
            'products',
            'preselectedVehicleId',
            'preselectedProductId',
            'csWaUrl',
        ));
    }

    public function store(Request $request, SaleService $saleService): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,vehicle_id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'complaint' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,product_id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'cf-turnstile-response' => [new TurnstileToken],
        ], [
            'vehicle_id.required' => 'Kendaraan armada wajib dipilih.',
            'booking_date.required' => 'Tanggal booking wajib diisi.',
            'booking_date.after_or_equal' => 'Tanggal booking tidak boleh di masa lalu.',
            'items.required' => 'Pilih minimal 1 jasa servis atau sparepart.',
        ]);

        if (! empty($validated['phone_number']) && ! $request->user()->phone_number) {
            $request->user()->update(['phone_number' => $validated['phone_number']]);
        }

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);

        $sale = $saleService->createCustomerBooking(
            customer: $request->user(),
            vehicle: $vehicle,
            itemsInput: $validated['items'],
            bookingDate: $validated['booking_date'],
            complaint: $validated['complaint'] ?? null,
        );

        return redirect()
            ->route('portal.orders.show', $sale)
            ->with('success', "Booking {$sale->orderCode()} berhasil dibuat! Silakan unggah bukti transfer BCA (Deposit atau Pelunasan) agar pesanan masuk antrean.");
    }
}
