<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentProofController extends Controller
{
    public function show(Payment $payment): StreamedResponse
    {
        $payment->loadMissing('sale');
        Gate::authorize('viewProof', $payment);

        if (! $payment->payment_proof || ! Storage::disk('local')->exists($payment->payment_proof)) {
            abort(404);
        }

        return Storage::disk('local')->response($payment->payment_proof, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
