<?php

namespace App\Enums;

enum ProductCategoryType: string
{
    case Service = 'SERVICE';
    case Goods = 'GOODS';

    public function label(): string
    {
        return match ($this) {
            self::Service => 'Jasa Servis',
            self::Goods => 'Sparepart & Oli',
        };
    }
}
