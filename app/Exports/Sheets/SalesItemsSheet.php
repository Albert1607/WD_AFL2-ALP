<?php

namespace App\Exports\Sheets;

use App\Models\Sale;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesItemsSheet implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  Collection<int, Sale>  $sales
     */
    public function __construct(
        private readonly Collection $sales,
    ) {}

    public function title(): string
    {
        return 'Rincian Item Nota';
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'No. Order',
            'Tanggal',
            'Pelanggan / Mitra',
            'Plat Nomor',
            'Nama Jasa / Sparepart',
            'Tipe',
            'Harga Satuan (Rp)',
            'Qty',
            'Subtotal (Rp)',
        ];
    }

    /**
     * @return Enumerable<int, array<int, mixed>>
     */
    public function collection(): Enumerable
    {
        $rows = collect();

        foreach ($this->sales as $sale) {
            foreach ($sale->items as $item) {
                $rows->push([
                    $sale->orderCode(),
                    $sale->created_at?->format('Y-m-d') ?? '-',
                    $sale->customer?->name ?? '-',
                    $sale->vehicle?->license_plate ?? 'Non-Servis',
                    $item->product?->name ?? 'Item',
                    $item->product?->category?->type?->value ?? '-',
                    (float) $item->unit_price,
                    (int) $item->quantity,
                    (float) $item->subtotal,
                ]);
            }
        }

        return $rows;
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
