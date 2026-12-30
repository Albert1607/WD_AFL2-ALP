<?php

namespace App\Enums;

enum CustomerType: string
{
    case Personal = 'PERSONAL';
    case Mitra = 'MITRA';

    public function label(): string
    {
        return match ($this) {
            self::Personal => 'Pelanggan Biasa',
            self::Mitra => 'Mitra Perusahaan',
        };
    }
}
