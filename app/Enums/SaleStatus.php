<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Booking = 'BOOKING';
    case Queued = 'QUEUED';
    case InProgress = 'IN_PROGRESS';
    case Completed = 'COMPLETED';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::Booking => 'Booking',
            self::Queued => 'Antrean (Queued)',
            self::InProgress => 'Dikerjakan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Booking => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            self::Queued => 'bg-sky-500/15 text-sky-300 border-sky-500/30',
            self::InProgress => 'bg-brand-blue/20 text-sky-200 border-brand-blue/50',
            self::Completed => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
            self::Cancelled => 'bg-red-500/15 text-red-300 border-red-500/30',
        };
    }
}
