@extends('layouts.admin')

@section('title', 'POS Penjualan & Booking – Admin KPM')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white font-heading">POS Penjualan Walk-in &amp; Antrean Booking</h1>
        <p class="text-sm text-slate-400">Kelola seluruh order servis &amp; pembelian sparepart beserta status pengerjaan dan pelunasan.</p>
    </div>
    <a href="{{ route('admin.sales.create') }}" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2.5">
        + Catat Penjualan Walk-in
    </a>
</div>

<div class="glass-card p-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-2 text-xs">
        <a href="{{ route('admin.sales.index') }}" class="px-3 py-1.5 {{ ! $status ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Semua</a>
        @foreach($statuses as $st)
            <a href="{{ route('admin.sales.index', ['status' => $st->value]) }}" class="px-3 py-1.5 {{ strtoupper((string) $status) === $st->value ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">
                {{ $st->value }}
            </a>
        @endforeach
    </div>
    <form method="GET" action="{{ route('admin.sales.index') }}" class="flex gap-2">
        @if($status) <input type="hidden" name="status" value="{{ $status }}"> @endif
        <input type="search" name="search" value="{{ $search }}" placeholder="Cari #ID, nama, plat..." class="bg-white/5 border border-white/15 px-3 py-1.5 text-xs text-white">
        <button type="submit" class="bg-white/10 hover:bg-brand-blue text-white text-xs font-semibold px-3 py-1.5 cursor-pointer">Cari</button>
    </form>
</div>

<div class="glass-card overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
            <tr>
                <th class="px-4 py-3">Order &amp; Tanggal</th>
                <th class="px-4 py-3">Pelanggan &amp; Kendaraan</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Total / Terbayar</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/8">
            @forelse($sales as $sale)
                @php $paid = $sale->verifiedPaidAmount(); @endphp
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-bold text-white">{{ $sale->orderCode() }}</div>
                        <div class="text-xs text-slate-500">{{ $sale->created_at->format('d M Y H:i') }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-white">{{ $sale->customer?->name }}</div>
                        <div class="text-xs text-slate-400">
                            {{ $sale->vehicle ? $sale->vehicle->displayLabel() : 'Beli Sparepart (Tanpa Kendaraan)' }}
                            · {{ $sale->items_count }} item
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase border {{ $sale->status->badgeClass() }}">
                            {{ $sale->status->value }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-xs">
                        <div class="font-bold text-white">Rp {{ number_format((float) $sale->total_amount, 0, ',', '.') }}</div>
                        <div class="{{ $sale->isFullyPaid() ? 'text-emerald-400' : 'text-amber-300' }}">
                            Verified: Rp {{ number_format($paid, 0, ',', '.') }}
                        </div>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.sales.show', $sale) }}" class="bg-white/10 hover:bg-brand-blue text-white text-xs font-semibold px-3 py-1.5">
                            Kelola →
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada transaksi.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($sales->hasPages())
        <div class="p-4 border-t border-white/8">{{ $sales->links('vendor.pagination.dark') }}</div>
    @endif
</div>
@endsection
