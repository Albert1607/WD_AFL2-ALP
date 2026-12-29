<?php

namespace App\Http\Controllers\Portal;

use App\Enums\PaymentType;
use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\PaymentService;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function store(
        Request $request,
        Sale $sale,
        PaymentService $paymentService,
        WhatsAppLinkBuilder $whatsApp,
    ): RedirectResponse {
        Gate::authorize('pay', $sale);

        $validated = $request->validate([
            'type' => ['required', Rule::enum(PaymentType::class)],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'type.required' => 'Pilih tipe pembayaran (Deposit atau Pelunasan).',
            'amount.required' => 'Nominal transfer wajib diisi.',
            'payment_proof.required' => 'Foto bukti transfer BCA wajib diunggah.',
            'payment_proof.image' => 'Bukti transfer harus berupa file gambar (JPG, PNG, WEBP).',
            'payment_proof.max' => 'Ukuran bukti transfer maksimal 4 MB.',
        ]);

        $payment = $paymentService->submitCustomerPayment(
            sale: $sale,
            type: PaymentType::from($validated['type']),
            amount: (float) $validated['amount'],
            proofFile: $request->file('payment_proof'),
            notes: $validated['notes'] ?? null,
        );

        $sale->loadMissing(['customer', 'vehicle']);

        return redirect()
            ->route('portal.orders.show', $sale)
            ->with('success', 'Bukti transfer berhasil diunggah dan menunggu verifikasi Admin. Klik tombol WhatsApp untuk konfirmasi cepat!')
            ->with('wa_redirect_url', $whatsApp->customerPaymentConfirmation($sale, $payment));
    }
}
