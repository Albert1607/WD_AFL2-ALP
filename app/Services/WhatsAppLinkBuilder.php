<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;

class WhatsAppLinkBuilder
{
    public function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return (string) config('bengkel.wa');
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public function buildUrl(?string $phone, string $message): string
    {
        $target = $this->normalizePhone($phone);

        return 'https://wa.me/'.$target.'?text='.rawurlencode($message);
    }

    public function toShop(string $message): string
    {
        return $this->buildUrl((string) config('bengkel.wa'), $message);
    }

    public function productInquiry(Product $product): string
    {
        $kind = $product->isGoods() ? 'produk' : 'layanan';

        return $this->toShop(
            "Halo Kardi Putra Motor, saya ingin konsultasi mengenai {$kind} {$product->name} ({$product->priceFormatted()})."
        );
    }

    public function bookingConsultation(?string $customerName = null, ?string $licensePlate = null): string
    {
        $parts = ['Halo CS Kardi Putra Motor'];
        if ($customerName) {
            $parts[] = "saya {$customerName}";
        }
        $suffix = $licensePlate ? " untuk kendaraan {$licensePlate}" : '';

        return $this->toShop(implode(', ', $parts).", saya ingin menanyakan estimasi pengerjaan servis{$suffix}.");
    }

    public function customerPaymentConfirmation(Sale $sale, Payment $payment): string
    {
        $amount = 'Rp '.number_format((float) $payment->amount, 0, ',', '.');
        $plate = $sale->vehicle?->license_plate ? " ({$sale->vehicle->license_plate})" : '';
        $customer = $sale->customer?->name ?? 'Pelanggan';

        return $this->toShop(
            "Halo Admin Kardi Putra Motor, saya {$customer} sudah mengunggah bukti transfer {$payment->type->value} sebesar {$amount} untuk Order {$sale->orderCode()}{$plate}. Mohon dibantu verifikasi."
        );
    }

    public function adminPaymentVerifiedMessage(Sale $sale, Payment $payment): string
    {
        $amount = 'Rp '.number_format((float) $payment->amount, 0, ',', '.');
        $plate = $sale->vehicle?->license_plate ? " ({$sale->vehicle->license_plate})" : '';
        $customer = $sale->customer?->name ?? 'Pelanggan';

        return "Halo {$customer}, pembayaran {$payment->type->value} {$amount} untuk Order {$sale->orderCode()}{$plate} sudah TERVERIFIKASI. Status kendaraan kini: {$sale->status->value}. Terima kasih telah mempercayakan armada Anda kepada Kardi Putra Motor.";
    }

    public function adminPaymentVerifiedUrl(Sale $sale, Payment $payment): string
    {
        return $this->buildUrl(
            $sale->customer?->phone_number,
            $this->adminPaymentVerifiedMessage($sale, $payment),
        );
    }

    public function adminPaymentRejectedMessage(Sale $sale, Payment $payment): string
    {
        $plate = $sale->vehicle?->license_plate ? " ({$sale->vehicle->license_plate})" : '';
        $customer = $sale->customer?->name ?? 'Pelanggan';
        $reason = $payment->notes ? " Alasan: {$payment->notes}." : '';

        return "Halo {$customer}, bukti transfer {$payment->type->value} untuk Order {$sale->orderCode()}{$plate} belum dapat kami verifikasi.{$reason} Mohon unggah ulang bukti transfer BCA yang benar melalui Portal Mitra.";
    }

    public function adminPaymentRejectedUrl(Sale $sale, Payment $payment): string
    {
        return $this->buildUrl(
            $sale->customer?->phone_number,
            $this->adminPaymentRejectedMessage($sale, $payment),
        );
    }

    public function adminStatusUpdateUrl(Sale $sale): string
    {
        $customer = $sale->customer?->name ?? 'Pelanggan';
        $plate = $sale->vehicle?->license_plate ? " ({$sale->vehicle->license_plate})" : '';
        $remaining = $sale->remainingAmount();
        $extra = '';

        if ($sale->status->value === 'COMPLETED') {
            $extra = $remaining > 0
                ? ' Sisa pelunasan: Rp '.number_format($remaining, 0, ',', '.').'.'
                : ' Pembayaran sudah lunas. Silakan cek riwayat servis & berikan ulasan di Portal Mitra.';
        }

        return $this->buildUrl(
            $sale->customer?->phone_number,
            "Halo {$customer}, update untuk Order {$sale->orderCode()}{$plate}: status pengerjaan saat ini adalah {$sale->status->label()}.{$extra}",
        );
    }

    public function serviceReminderUrl(Sale $sale): string
    {
        $customer = $sale->customer?->name ?? 'Pelanggan';
        $plate = $sale->vehicle?->license_plate ?? '-';
        $model = $sale->vehicle?->vehicleModel?->fullName() ?? 'kendaraan Anda';
        $due = $sale->next_service_estimate?->format('d M Y') ?? '-';

        return $this->buildUrl(
            $sale->customer?->phone_number,
            "Halo {$customer}, pengingat servis berkala untuk {$model} ({$plate}) di Kardi Putra Motor. Estimasi jadwal servis berikutnya: {$due}. Silakan booking jadwal melalui Portal Mitra atau balas pesan ini.",
        );
    }
}
