<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use App\Exports\SalesReportExport;
use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function sales(Request $request): View
    {
        [$startDate, $endDate, $periodLabel, $filters] = $this->resolveFilters($request);
        $sales = $this->querySales($startDate, $endDate, $filters['customer_id'], $filters['status']);

        $summary = $this->computeSummary($sales);
        $customers = User::customers()->orderBy('name')->get();

        return view('admin.reports.sales', [
            'sales' => $sales,
            'summary' => $summary,
            'customers' => $customers,
            'statuses' => SaleStatus::cases(),
            'periodLabel' => $periodLabel,
            'filters' => $filters,
        ]);
    }

    public function exportSales(Request $request): BinaryFileResponse
    {
        [$startDate, $endDate, $periodLabel, $filters] = $this->resolveFilters($request);
        $sales = $this->querySales($startDate, $endDate, $filters['customer_id'], $filters['status']);

        $slugDate = $startDate->isSameDay($endDate)
            ? $startDate->format('Y-m-d')
            : $startDate->format('Y-m-d').'_sd_'.$endDate->format('Y-m-d');

        $filename = "laporan-penjualan-kpm-{$slugDate}.xlsx";

        return Excel::download(new SalesReportExport($sales, $periodLabel), $filename);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string, 3: array{mode: string, date: string, month: string, start_date: string, end_date: string, customer_id: int|null, status: string|null}}
     */
    private function resolveFilters(Request $request): array
    {
        $mode = in_array($request->query('mode'), ['daily', 'monthly', 'range'], true)
            ? (string) $request->query('mode')
            : 'daily';

        $dateStr = is_string($request->query('date')) && $request->query('date') !== ''
            ? $request->query('date')
            : now()->toDateString();

        $monthStr = is_string($request->query('month')) && preg_match('/^\d{4}-\d{2}$/', $request->query('month'))
            ? $request->query('month')
            : now()->format('Y-m');

        $startStr = is_string($request->query('start_date')) && $request->query('start_date') !== ''
            ? $request->query('start_date')
            : now()->startOfMonth()->toDateString();

        $endStr = is_string($request->query('end_date')) && $request->query('end_date') !== ''
            ? $request->query('end_date')
            : now()->toDateString();

        if ($mode === 'monthly') {
            $start = Carbon::createFromFormat('Y-m', $monthStr)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $periodLabel = 'Bulanan: '.$start->translatedFormat('F Y');
        } elseif ($mode === 'range') {
            $start = Carbon::parse($startStr)->startOfDay();
            $end = Carbon::parse($endStr)->endOfDay();
            if ($end->lt($start)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }
            $periodLabel = $start->format('d M Y').' s/d '.$end->format('d M Y');
        } else {
            $start = Carbon::parse($dateStr)->startOfDay();
            $end = $start->copy()->endOfDay();
            $periodLabel = 'Harian: '.$start->format('d M Y');
        }

        $customerId = $request->integer('customer_id') ?: null;
        $rawStatus = $request->query('status');
        $status = is_string($rawStatus) && SaleStatus::tryFrom(strtoupper($rawStatus))
            ? strtoupper($rawStatus)
            : null;

        return [
            $start,
            $end,
            $periodLabel,
            [
                'mode' => $mode,
                'date' => $start->toDateString(),
                'month' => $monthStr,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'customer_id' => $customerId,
                'status' => $status,
            ],
        ];
    }

    /**
     * @return Collection<int, Sale>
     */
    private function querySales(Carbon $start, Carbon $end, ?int $customerId, ?string $status): Collection
    {
        $query = Sale::with([
            'customer',
            'cashier',
            'vehicle.vehicleModel.brand',
            'items.product.category',
            'payments',
        ])
            ->whereBetween('created_at', [$start, $end])
            ->where('status', '!=', SaleStatus::Cancelled)
            ->orderBy('created_at');

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        if ($status) {
            $query->where('status', SaleStatus::from($status));
        }

        return $query->get();
    }

    /**
     * @param  Collection<int, Sale>  $sales
     * @return array{total_omzet: float, total_deposit: float, total_settlement: float, total_verified: float, total_receivable: float, transaction_count: int}
     */
    private function computeSummary(Collection $sales): array
    {
        $totalOmzet = 0.0;
        $totalDeposit = 0.0;
        $totalSettlement = 0.0;

        foreach ($sales as $sale) {
            $totalOmzet += (float) $sale->total_amount;
            $verified = $sale->payments->where('status', PaymentStatus::Verified);
            $totalDeposit += (float) $verified->where('type', PaymentType::Deposit)->sum('amount');
            $totalSettlement += (float) $verified->where('type', PaymentType::Settlement)->sum('amount');
        }

        $totalVerified = $totalDeposit + $totalSettlement;

        return [
            'total_omzet' => $totalOmzet,
            'total_deposit' => $totalDeposit,
            'total_settlement' => $totalSettlement,
            'total_verified' => $totalVerified,
            'total_receivable' => max(0.0, round($totalOmzet - $totalVerified, 2)),
            'transaction_count' => $sales->count(),
        ];
    }
}
