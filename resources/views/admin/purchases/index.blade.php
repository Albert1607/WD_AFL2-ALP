@extends('layouts.admin')

@section('title', 'PO Pembelian Supplier – Admin KPM')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white font-heading">Purchase Orders (PO Pembelian Supplier)</h1>
        <p class="text-sm text-slate-400">Buat PO pengadaan stok. Saat status diubah ke RECEIVED, stok otomatis bertambah dan tercatat di stock_logs.</p>
    </div>
    <a href="{{ route('admin.purchases.create') }}" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2.5">
        + Buat PO Pembelian
    </a>
</div>

<div class="glass-card p-3 flex flex-wrap gap-2 text-xs">
    <a href="{{ route('admin.purchases.index') }}" class="px-3 py-1.5 {{ ! $status ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Semua</a>
    @foreach($statuses as $st)
        <a href="{{ route('admin.purchases.index', ['status' => $st->value]) }}" class="px-3 py-1.5 {{ strtoupper((string) $status) === $st->value ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">
            {{ $st->value }}
        </a>
    @endforeach
</div>

<div class="glass-card overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
            <tr>
                <th class="px-4 py-3">Kode PO &amp; Tanggal</th>
                <th class="px-4 py-3">Supplier</th>
                <th class="px-4 py-3">Total / Dibayar</th>
                <th class="px-4 py-3">Status Pengiriman</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/8">
            @forelse($purchases as $po)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-bold text-white">{{ $po->poCode() }}</div>
                        <div class="text-xs text-slate-500">{{ $po->created_at->format('d M Y') }} · {{ $po->items_count }} item</div>
                    </td>
                    <td class="px-4 py-3 text-white font-medium">{{ $po->supplier?->name }}</td>
                    <td class="px-4 py-3 text-xs">
                        <div class="font-bold text-white">Rp {{ number_format((float) $po->total_amount, 0, ',', '.') }}</div>
                        <div class="text-emerald-400">Dibayar: Rp {{ number_format((float) $po->total_paid, 0, ',', '.') }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase border {{ $po->delivery_status->badgeClass() }}">
                            {{ $po->delivery_status->value }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.purchases.show', $po) }}" class="bg-white/10 hover:bg-brand-blue text-white text-xs font-semibold px-3 py-1.5">
                            Kelola PO →
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada Purchase Order.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($purchases->hasPages())
        <div class="p-4 border-t border-white/8">{{ $purchases->links('vendor.pagination.dark') }}</div>
    @endif
</div>
@endsection
