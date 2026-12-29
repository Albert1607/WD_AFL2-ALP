<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function submitCustomerPayment(
        Sale $sale,
        PaymentType $type,
        float $amount,
        UploadedFile $proofFile,
        ?string $notes = null,
    ): Payment {
        return DB::transaction(function () use ($sale, $type, $amount, $proofFile, $notes): Payment {
            $lockedSale = Sale::with('payments')->whereKey($sale->sale_id)->lockForUpdate()->firstOrFail();
            $this->validatePaymentEligibility($lockedSale, $type, $amount);

            $proofPath = $proofFile->store('payment-proofs', 'local');

            return Payment::create([
                'sale_id' => $lockedSale->sale_id,
                'verified_by' => null,
                'type' => $type,
                'method' => PaymentMethod::NonCash,
                'amount' => $amount,
                'payment_proof' => $proofPath,
                'status' => PaymentStatus::Pending,
                'notes' => $notes,
                'verified_at' => null,
                'created_at' => now(),
            ]);
        });
    }

    public function recordAdminPayment(
        Sale $sale,
        User $admin,
        PaymentType $type,
        PaymentMethod $method,
        float $amount,
        ?UploadedFile $proofFile = null,
        ?string $notes = null,
    ): Payment {
        return DB::transaction(function () use ($sale, $admin, $type, $method, $amount, $proofFile, $notes): Payment {
            $lockedSale = Sale::with('payments')->whereKey($sale->sale_id)->lockForUpdate()->firstOrFail();
            $this->validatePaymentEligibility($lockedSale, $type, $amount);

            $proofPath = $proofFile ? $proofFile->store('payment-proofs', 'local') : null;

            $payment = Payment::create([
                'sale_id' => $lockedSale->sale_id,
                'verified_by' => $admin->user_id,
                'type' => $type,
                'method' => $method,
                'amount' => $amount,
                'payment_proof' => $proofPath,
                'status' => PaymentStatus::Verified,
                'notes' => $notes,
                'verified_at' => now(),
                'created_at' => now(),
            ]);

            if ($lockedSale->status === SaleStatus::Booking) {
                $lockedSale->status = SaleStatus::Queued;
                $lockedSale->cashier_id ??= $admin->user_id;
                $lockedSale->save();
            }

            return $payment;
        });
    }

    public function verifyPayment(Payment $payment, User $admin, ?string $notes = null): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $notes): Payment {
            $lockedPayment = Payment::whereKey($payment->payment_id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini sudah diproses sebelumnya.',
                ]);
            }

            $lockedSale = Sale::with('payments')->whereKey($lockedPayment->sale_id)->lockForUpdate()->firstOrFail();

            $verifiedTotal = (float) $lockedSale->payments
                ->where('status', PaymentStatus::Verified)
                ->sum('amount');

            if (($verifiedTotal + (float) $lockedPayment->amount) > ((float) $lockedSale->total_amount + 0.01)) {
                throw ValidationException::withMessages([
                    'payment' => 'Nominal pembayaran melebihi total tagihan transaksi.',
                ]);
            }

            $lockedPayment->status = PaymentStatus::Verified;
            $lockedPayment->verified_by = $admin->user_id;
            $lockedPayment->verified_at = now();
            if ($notes !== null && trim($notes) !== '') {
                $lockedPayment->notes = $notes;
            }
            $lockedPayment->save();

            if ($lockedSale->status === SaleStatus::Booking) {
                $lockedSale->status = SaleStatus::Queued;
                $lockedSale->cashier_id ??= $admin->user_id;
                $lockedSale->save();
            }

            return $lockedPayment->fresh(['sale.customer', 'sale.vehicle', 'verifier']);
        });
    }

    public function rejectPayment(Payment $payment, User $admin, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason): Payment {
            $lockedPayment = Payment::whereKey($payment->payment_id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini sudah diproses sebelumnya.',
                ]);
            }

            $lockedPayment->status = PaymentStatus::Rejected;
            $lockedPayment->verified_by = $admin->user_id;
            $lockedPayment->verified_at = now();
            $lockedPayment->notes = $reason;
            $lockedPayment->save();

            return $lockedPayment->fresh(['sale.customer', 'sale.vehicle', 'verifier']);
        });
    }

    private function validatePaymentEligibility(Sale $sale, PaymentType $type, float $amount): void
    {
        if ($sale->status === SaleStatus::Cancelled) {
            throw ValidationException::withMessages([
                'amount' => 'Transaksi yang dibatalkan tidak dapat menerima pembayaran.',
            ]);
        }

        if ((float) $sale->total_amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Total tagihan transaksi harus lebih dari Rp 0.',
            ]);
        }

        $activePayments = $sale->payments->where('status', '!=', PaymentStatus::Rejected);

        if ($activePayments->count() >= 2) {
            throw ValidationException::withMessages([
                'amount' => 'Pembayaran dibatasi maksimal 2 tahap (Deposit dan Pelunasan).',
            ]);
        }

        if ($activePayments->contains(fn (Payment $p): bool => $p->type === $type)) {
            throw ValidationException::withMessages([
                'type' => "Pembayaran tahap {$type->label()} sudah tercatat untuk transaksi ini.",
            ]);
        }

        $activeTotal = (float) $activePayments->sum('amount');
        $remaining = round((float) $sale->total_amount - $activeTotal, 2);

        if ($remaining <= 0.009) {
            throw ValidationException::withMessages([
                'amount' => 'Seluruh tagihan untuk transaksi ini sudah terpenuhi atau sedang menunggu verifikasi.',
            ]);
        }

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran harus lebih dari 0.',
            ]);
        }

        if ($amount > ($remaining + 0.01)) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran melebihi sisa tagihan sebesar Rp '.number_format($remaining, 0, ',', '.').'.',
            ]);
        }

        if ($type === PaymentType::Settlement && abs($amount - $remaining) > 0.01) {
            throw ValidationException::withMessages([
                'amount' => 'Pembayaran pelunasan (SETTLEMENT) harus melunasi tepat sisa tagihan sebesar Rp '.number_format($remaining, 0, ',', '.').' (tidak menerima cicilan).',
            ]);
        }

        if ($type === PaymentType::Deposit && abs($amount - $remaining) <= 0.01) {
            throw ValidationException::withMessages([
                'type' => 'Untuk pembayaran penuh 100%, pilih tipe Pelunasan (SETTLEMENT).',
            ]);
        }
    }
}
