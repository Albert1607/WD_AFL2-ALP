<?php

namespace App\Enums;

enum PurchaseDeliveryStatus: string
{
    case Queued = 'QUEUED';
    case Shipping = 'SHIPPING';
    case Received = 'RECEIVED';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Antrean PO',
            self::Shipping => 'Dalam Pengiriman',
            self::Received => 'Diterima',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Queued => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            self::Shipping => 'bg-sky-500/15 text-sky-300 border-sky-500/30',
            self::Received => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
        };
    }
}
