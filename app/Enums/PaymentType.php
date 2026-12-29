<?php

namespace App\Enums;

enum PaymentType: string
{
    case Deposit = 'DEPOSIT';
    case Settlement = 'SETTLEMENT';

    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Deposit',
            self::Settlement => 'Pelunasan',
        };
    }
}
