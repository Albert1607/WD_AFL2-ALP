<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'PENDING';
    case Verified = 'VERIFIED';
    case Rejected = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Verifikasi',
            self::Verified => 'Terverifikasi',
            self::Rejected => 'Ditolak',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            self::Verified => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
            self::Rejected => 'bg-red-500/15 text-red-300 border-red-500/30',
        };
    }
}
