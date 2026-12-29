@extends('layouts.admin')

@section('title', 'Laporan Penjualan & Export Excel – Admin KPM')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white font-heading">Laporan Penjualan &amp; Export Excel (.xlsx)</h1>
        <p class="text-sm text-slate-400">Pengganti rekap tusuk nota harian &amp; penagihan bulanan ke akuntan perusahaan mitra.</p>
    </div>
    <a href="{{ route('admin.reports.sales.export', array_filter($filters)) }}"
       class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-5 py-2.5">
        ↓ Export Excel (.xlsx)
    </a>
</div>

{{-- Filter Form --}}
<form method="GET" action="{{ route('admin.reports.sales') }}" class="glass-card p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
    <div>
        <label class="block text-xs text-slate-300 mb-1">Periode</label>
        <select name="mode" onchange="this.form.submit()" class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-xs text-white">
            <option value="daily" {{ $filters['mode'] === 'daily' ? 'selected' : '' }}>Harian</option>
            <option value="monthly" {{ $filters['mode'] === 'monthly' ? 'selected' : '' }}>Bulanan</option>
            <option value="range" {{ $filters['mode'] === 'range' ? 'selected' : '' }}>Rentang Tanggal</option>
        </select>
    </div>

    @if($filters['mode'] === 'daily')
        <div>
            <label class="block text-xs text-slate-300 mb-1">Tanggal</label>
            <input type="date" name="date" value="{{ $filters['date'] }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-xs text-white">
        </div>
    @elseif($filters['mode'] === 'monthly')
        <div>
            <label class="block text-xs text-slate-300 mb-1">Bulan</label>
            <input type="month" name="month" value="{{ $filters['month'] }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-xs text-white">
        </div>
    @else
        <div>
            <label class="block text-xs text-slate-300 mb-1">Mulai</label>
            <input type="date" name="start_date" value="{{ $filters['start_date'] }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-xs text-white">
        </div>
        <div>
            <label class="block text-xs text-slate-300 mb-1">Sampai</label>
            <input type="date" name="end_date" value="{{ $filters['end_date'] }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-xs text-white">
        </div>
    @endif

    <div>
        <label class="block text-xs text-slate-300 mb-1">Filter Mitra / Pelanggan</label>
        <select name="customer_id" class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-xs text-white">
            <option value="">Semua Pelanggan</option>
            @foreach($customers as $c)
                <option value="{{ $c->user_id }}" {{ $filters['customer_id'] === $c->user_id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block text-xs text-slate-300 mb-1">Status Order</label>
        <select name="status" class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-xs text-white">
            <option value="">Semua Aktif</option>
            @foreach($statuses as $st)
                @if($st !== \App\Enums\SaleStatus::Cancelled)
                    <option value="{{ $st->value }}" {{ $filters['status'] === $st->value ? 'selected' : '' }}>{{ $st->value }}</option>
                @endif
            @endforeach
        </select>
    </div>

    <div>
        <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-xs font-semibold py-2.5 cursor-pointer">
            Terapkan Filter
        </button>
    </div>
</form>

{{-- Summary Cards --}}
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
    <div class="glass-card p-4">
        <div class="text-[11px] uppercase text-slate-400">Jumlah Nota</div>
        <div class="text-xl font-extrabold text-white font-heading mt-1">{{ $summary['transaction_count'] }}</div>
        <div class="text-[11px] text-slate-500 mt-0.5">{{ $periodLabel }}</div>
    </div>
    <div class="glass-card p-4">
        <div class="text-[11px] uppercase text-slate-400">Total Omzet</div>
        <div class="text-lg font-extrabold text-white font-heading mt-1">Rp {{ number_format($summary['total_omzet'], 0, ',', '.') }}</div>
    </div>
    <div class="glass-card p-4">
        <div class="text-[11px] uppercase text-slate-400">Deposit Verified</div>
        <div class="text-lg font-extrabold text-sky-300 font-heading mt-1">Rp {{ number_format($summary['total_deposit'], 0, ',', '.') }}</div>
    </div>
    <div class="glass-card p-4">
        <div class="text-[11px] uppercase text-slate-400">Pelunasan Verified</div>
        <div class="text-lg font-extrabold text-emerald-400 font-heading mt-1">Rp {{ number_format($summary['total_settlement'], 0, ',', '.') }}</div>
    </div>
    <div class="glass-card p-4">
        <div class="text-[11px] uppercase text-slate-400">Piutang / Sisa</div>
        <div class="text-lg font-extrabold text-amber-300 font-heading mt-1">Rp {{ number_format($summary['total_receivable'], 0, ',', '.') }}</div>
    </div>
</div>

{{-- Preview Table --}}
<div class="glass-card overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
            <tr>
                <th class="px-4 py-3">Order &amp; Tanggal</th>
                <th class="px-4 py-3">Pelanggan &amp; Plat</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Tagihan</th>
                <th class="px-4 py-3 text-right">Verified</th>
                <th class="px-4 py-3 text-right">Piutang</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/8">
            @forelse($sales as $sale)
                @php
                    $verified = $sale->verifiedPaidAmount();
                    $remaining = $sale->remainingAmount();
                @endphp
                <tr>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.sales.show', $sale) }}" class="font-semibold text-brand-blue hover:underline">{{ $sale->orderCode() }}</a>
                        <div class="text-xs text-slate-500">{{ $sale->created_at->format('d M Y H:i') }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-white">{{ $sale->customer?->name }}</div>
                        <div class="text-xs text-slate-400">{{ $sale->vehicle?->license_plate ?? 'Non-Servis' }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase border {{ $sale->status->badgeClass() }}">{{ $sale->status->value }}</span>
                    </td>
                    <td class="px-4 py-3 text-right font-semibold text-white">Rp {{ number_format((float) $sale->total_amount, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-right text-emerald-400">Rp {{ number_format($verified, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 text-right {{ $remaining > 0 ? 'text-amber-300 font-semibold' : 'text-slate-500' }}">Rp {{ number_format($remaining, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada transaksi pada periode filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
