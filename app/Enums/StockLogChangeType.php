<?php

namespace App\Enums;

enum StockLogChangeType: string
{
    case Sale = 'SALE';
    case Purchase = 'PURCHASE';
    case Opname = 'OPNAME';
    case Other = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Penjualan',
            self::Purchase => 'Pembelian PO',
            self::Opname => 'Stok Opname',
            self::Other => 'Lainnya',
        };
    }
}
