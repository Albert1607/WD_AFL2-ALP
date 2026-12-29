<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'CASH';
    case NonCash = 'NON_CASH';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai (Kasir)',
            self::NonCash => 'Transfer BCA',
        };
    }
}
