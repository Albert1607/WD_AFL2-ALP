@extends('layouts.admin')

@section('title', 'Audit Stock Logs & Opname – Admin KPM')

@section('content')
<div>
    <h1 class="text-2xl font-bold text-white font-heading">Audit Mutasi Stok (stock_logs) &amp; Stok Opname</h1>
    <p class="text-sm text-slate-400">Seluruh mutasi stok otomatis dari penjualan (SALE), penerimaan PO (PURCHASE), dan opname manual tercatat permanen.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Catat Stok Opname / Penyesuaian</h2>
        <form method="POST" action="{{ route('admin.stock-logs.adjust') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Produk Barang (GOODS)</label>
                <select name="product_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    @foreach($goodsProducts as $p)
                        <option value="{{ $p->product_id }}">{{ $p->name }} (Stok: {{ $p->stock_quantity }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Jenis Mutasi</label>
                <select name="change_type" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    <option value="OPNAME">Stok Opname (OPNAME)</option>
                    <option value="OTHER">Penyesuaian Lainnya (OTHER)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Jumlah Stok Fisik Baru</label>
                <input type="number" min="0" name="stock_after" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Alasan / Catatan Audit (Wajib)</label>
                <textarea name="notes" rows="2" required placeholder="Contoh: Hasil stok opname bulanan rak oli" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white"></textarea>
            </div>
            <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                Simpan Penyesuaian Stok
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 space-y-4">
        <form method="GET" action="{{ route('admin.stock-logs.index') }}" class="glass-card p-4 flex flex-wrap gap-3 items-center">
            <select name="product_id" class="bg-[#11151c] border border-white/15 px-3 py-1.5 text-xs text-white">
                <option value="">Semua Produk Barang</option>
                @foreach($goodsProducts as $p)
                    <option value="{{ $p->product_id }}" {{ $productId === $p->product_id ? 'selected' : '' }}>{{ $p->name }}</option>
                @endforeach
            </select>
            <select name="change_type" class="bg-[#11151c] border border-white/15 px-3 py-1.5 text-xs text-white">
                <option value="">Semua Tipe Mutasi</option>
                @foreach($changeTypes as $ct)
                    <option value="{{ $ct->value }}" {{ strtoupper((string) $changeType) === $ct->value ? 'selected' : '' }}>{{ $ct->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="bg-brand-blue text-white text-xs font-semibold px-4 py-1.5 cursor-pointer">Filter</button>
            @if($productId || $changeType)
                <a href="{{ route('admin.stock-logs.index') }}" class="text-xs text-slate-400 hover:text-white">Reset</a>
            @endif
        </form>

        <div class="glass-card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3">Mutasi</th>
                        <th class="px-4 py-3">Pelaku &amp; Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/8">
                    @forelse($logs as $log)
                        @php $delta = $log->delta(); @endphp
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-400 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 font-semibold text-white">{{ $log->product?->name }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase border border-white/15 bg-white/5 text-slate-200">
                                    {{ $log->change_type->value }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap">
                                <span class="text-slate-400">{{ $log->stock_before }} →</span>
                                <span class="font-bold text-white">{{ $log->stock_after }}</span>
                                <span class="ml-1 font-bold {{ $delta >= 0 ? 'text-emerald-400' : 'text-red-400' }}">
                                    ({{ $delta >= 0 ? '+' . $delta : $delta }})
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="text-slate-300">{{ $log->user?->name }}</div>
                                <div class="text-slate-500">{{ $log->notes }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada log mutasi stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if($logs->hasPages())
                <div class="p-4 border-t border-white/8">{{ $logs->links('vendor.pagination.dark') }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
