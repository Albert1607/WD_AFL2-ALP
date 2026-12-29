<?php

namespace App\Enums;

enum UserRole: string
{
    case Customer = 'CUSTOMER';
    case Admin = 'ADMIN';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Mitra / Pelanggan',
            self::Admin => 'Admin Bengkel',
        };
    }
}
