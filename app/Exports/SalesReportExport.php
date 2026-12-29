<?php

namespace App\Exports;

use App\Exports\Sheets\SalesItemsSheet;
use App\Exports\Sheets\SalesSummarySheet;
use App\Models\Sale;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SalesReportExport implements Export, WithMultipleSheets
{
    /**
     * @param  Collection<int, Sale>  $sales
     */
    public function __construct(
        private readonly Collection $sales,
        private readonly string $periodLabel,
    ) {}

    /**
     * @return array<int, Export>
     */
    public function sheets(): array
    {
        return [
            new SalesSummarySheet($this->sales, $this->periodLabel),
            new SalesItemsSheet($this->sales),
        ];
    }
}
