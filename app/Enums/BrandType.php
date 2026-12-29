<?php

namespace App\Enums;

enum BrandType: string
{
    case Vehicle = 'VEHICLE';
    case Sparepart = 'SPAREPART';
    case Both = 'BOTH';

    public function label(): string
    {
        return match ($this) {
            self::Vehicle => 'Kendaraan',
            self::Sparepart => 'Sparepart & Oli',
            self::Both => 'Kendaraan & Sparepart',
        };
    }
}
