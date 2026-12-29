<?php

namespace App\Exports\Sheets;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Sale;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesSummarySheet implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  Collection<int, Sale>  $sales
     */
    public function __construct(
        private readonly Collection $sales,
        private readonly string $periodLabel,
    ) {}

    public function title(): string
    {
        return 'Ringkasan Penjualan';
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'No. Order',
            'Tanggal Transaksi',
            'Pelanggan / Mitra',
            'Plat Nomor',
            'Model Kendaraan',
            'Odometer (KM)',
            'Status Order',
            'Total Tagihan (Rp)',
            'Deposit Verified (Rp)',
            'Pelunasan Verified (Rp)',
            'Total Terbayar (Rp)',
            'Sisa Piutang (Rp)',
            'Kasir / Admin',
            'Estimasi Servis Berikutnya',
        ];
    }

    /**
     * @return Enumerable<int, array<int, mixed>>
     */
    public function collection(): Enumerable
    {
        $rows = $this->sales->map(function (Sale $sale): array {
            $verified = $sale->payments->where('status', PaymentStatus::Verified);
            $deposit = (float) $verified->where('type', PaymentType::Deposit)->sum('amount');
            $settlement = (float) $verified->where('type', PaymentType::Settlement)->sum('amount');
            $paid = $deposit + $settlement;
            $remaining = max(0.0, round((float) $sale->total_amount - $paid, 2));

            return [
                $sale->orderCode(),
                $sale->created_at?->format('Y-m-d H:i') ?? '-',
                $sale->customer?->name ?? '-',
                $sale->vehicle?->license_plate ?? 'Non-Servis',
                $sale->vehicle?->vehicleModel?->fullName() ?? '-',
                $sale->service_mileage ?? '-',
                $sale->status->value,
                (float) $sale->total_amount,
                $deposit,
                $settlement,
                $paid,
                $remaining,
                $sale->cashier?->name ?? '-',
                $sale->next_service_estimate?->format('Y-m-d') ?? '-',
            ];
        });

        // Totals footer row
        $totalTagihan = (float) $rows->sum(fn (array $r): float => (float) $r[7]);
        $totalDeposit = (float) $rows->sum(fn (array $r): float => (float) $r[8]);
        $totalSettlement = (float) $rows->sum(fn (array $r): float => (float) $r[9]);
        $totalPaid = (float) $rows->sum(fn (array $r): float => (float) $r[10]);
        $totalRemaining = (float) $rows->sum(fn (array $r): float => (float) $r[11]);

        $rows->push([
            'TOTAL',
            $this->periodLabel,
            $this->sales->count().' Transaksi',
            '',
            '',
            '',
            '',
            $totalTagihan,
            $totalDeposit,
            $totalSettlement,
            $totalPaid,
            $totalRemaining,
            '',
            '',
        ]);

        return $rows;
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $lastRow = $this->sales->count() + 2;

        return [
            1 => ['font' => ['bold' => true]],
            $lastRow => ['font' => ['bold' => true]],
        ];
    }
}
