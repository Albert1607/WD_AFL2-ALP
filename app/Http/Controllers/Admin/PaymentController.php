<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request, WhatsAppLinkBuilder $whatsApp): View
    {
        $statusFilter = $request->query('status', 'PENDING');
        $selectedId = $request->integer('selected') ?: null;

        $query = Payment::with(['sale.customer', 'sale.vehicle.vehicleModel.brand', 'verifier'])
            ->latest('created_at');

        if (is_string($statusFilter) && strtoupper($statusFilter) !== 'ALL' && PaymentStatus::tryFrom(strtoupper($statusFilter))) {
            $query->where('status', PaymentStatus::from(strtoupper($statusFilter)));
        }

        $payments = $query->paginate(15)->withQueryString();

        $selectedPayment = $selectedId
            ? Payment::with(['sale.customer', 'sale.vehicle.vehicleModel.brand', 'verifier'])->find($selectedId)
            : $payments->first();

        $draftWaMessage = ($selectedPayment && $selectedPayment->sale)
            ? $whatsApp->adminPaymentVerifiedMessage($selectedPayment->sale, $selectedPayment)
            : null;

        return view('admin.payments.index', compact(
            'payments',
            'statusFilter',
            'selectedPayment',
            'draftWaMessage',
        ));
    }

    public function verify(
        Request $request,
        Payment $payment,
        PaymentService $paymentService,
        WhatsAppLinkBuilder $whatsApp,
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $verified = $paymentService->verifyPayment($payment, $request->user(), $validated['notes'] ?? null);

        return redirect()
            ->route('admin.payments.index')
            ->with('success', "Pembayaran {$verified->type->label()} untuk {$verified->sale->orderCode()} berhasil TERVERIFIKASI (status order: {$verified->sale->status->value}).")
            ->with('wa_redirect_url', $whatsApp->adminPaymentVerifiedUrl($verified->sale, $verified));
    }

    public function reject(
        Request $request,
        Payment $payment,
        PaymentService $paymentService,
        WhatsAppLinkBuilder $whatsApp,
    ): RedirectResponse {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:500'],
        ], [
            'notes.required' => 'Alasan penolakan bukti transfer wajib diisi agar pelanggan dapat mengunggah ulang.',
        ]);

        $rejected = $paymentService->rejectPayment($payment, $request->user(), $validated['notes']);

        return redirect()
            ->route('admin.payments.index')
            ->with('success', "Bukti pembayaran untuk {$rejected->sale->orderCode()} ditolak. Kirim notifikasi WA agar pelanggan mengunggah ulang bukti.")
            ->with('wa_redirect_url', $whatsApp->adminPaymentRejectedUrl($rejected->sale, $rejected));
    }
}
