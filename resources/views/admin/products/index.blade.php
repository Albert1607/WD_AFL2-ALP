@extends('layouts.admin')

@section('title', 'Produk & Jasa – Admin KPM')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white font-heading">Master Produk &amp; Jasa</h1>
        <p class="text-sm text-slate-400">Kelola jasa servis (interval berkala &amp; durasi) dan sparepart/oli (stok, min_stock, harga jual) dengan Soft Deletes.</p>
    </div>
    <a href="{{ route('admin.products.create') }}" class="inline-flex items-center justify-center bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2.5">
        + Tambah Produk / Jasa
    </a>
</div>

<div class="glass-card p-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-2 text-xs">
        <a href="{{ route('admin.products.index') }}" class="px-3 py-1.5 {{ ! $type && ! $showTrashed ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300 hover:text-white' }}">Semua Aktif</a>
        <a href="{{ route('admin.products.index', ['type' => 'SERVICE']) }}" class="px-3 py-1.5 {{ strtoupper((string) $type) === 'SERVICE' ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300 hover:text-white' }}">Jasa Servis</a>
        <a href="{{ route('admin.products.index', ['type' => 'GOODS']) }}" class="px-3 py-1.5 {{ strtoupper((string) $type) === 'GOODS' ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300 hover:text-white' }}">Sparepart &amp; Oli</a>
        <a href="{{ route('admin.products.index', ['trashed' => 1]) }}" class="px-3 py-1.5 {{ $showTrashed ? 'bg-amber-600 text-white' : 'bg-white/5 text-slate-300 hover:text-white' }}">Arsip (Terhapus)</a>
    </div>

    <form method="GET" action="{{ route('admin.products.index') }}" class="flex gap-2">
        @if($type) <input type="hidden" name="type" value="{{ $type }}"> @endif
        @if($showTrashed) <input type="hidden" name="trashed" value="1"> @endif
        <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama item..." class="bg-white/5 border border-white/15 px-3 py-1.5 text-xs text-white focus:border-brand-blue focus:outline-none">
        <button type="submit" class="bg-white/10 hover:bg-brand-blue text-white text-xs font-semibold px-3 py-1.5 cursor-pointer">Cari</button>
    </form>
</div>

<div class="glass-card overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
            <tr>
                <th class="px-4 py-3">Item</th>
                <th class="px-4 py-3">Kategori / Tipe</th>
                <th class="px-4 py-3">Harga</th>
                <th class="px-4 py-3">Stok / Interval</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/8">
            @forelse($products as $product)
                <tr>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-12 h-10 object-cover shrink-0">
                            <div>
                                <div class="font-semibold text-white">{{ $product->name }}</div>
                                <div class="text-xs text-slate-500">{{ $product->brand?->name ?? 'Umum' }} · /{{ $product->slug }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 text-[10px] font-semibold uppercase border {{ $product->isGoods() ? 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300' : 'border-brand-blue/40 bg-brand-blue/15 text-sky-300' }}">
                            {{ $product->category?->type->value }}
                        </span>
                        <div class="text-xs text-slate-400 mt-1">{{ $product->category?->name }}</div>
                    </td>
                    <td class="px-4 py-3 font-semibold text-white">{{ $product->priceFormatted() }}</td>
                    <td class="px-4 py-3 text-xs">
                        @if($product->isGoods())
                            <span class="{{ $product->stock_quantity <= $product->min_stock ? 'text-amber-300 font-semibold' : 'text-emerald-300' }}">
                                Stok: {{ $product->stock_quantity }} / Min {{ $product->min_stock }}
                            </span>
                        @else
                            <div class="text-slate-300">{{ $product->service_estimated_duration ?? '-' }}</div>
                            @if($product->service_interval_days)
                                <div class="text-slate-500">Interval: {{ $product->service_interval_days }} hari</div>
                            @endif
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                        @if($showTrashed)
                            <form method="POST" action="{{ route('admin.products.restore', $product->product_id) }}" class="inline">
                                @csrf
                                <button type="submit" class="text-xs text-emerald-400 hover:underline cursor-pointer">Pulihkan</button>
                            </form>
                        @else
                            <a href="{{ route('admin.products.edit', $product) }}" class="text-xs text-brand-blue hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline" onsubmit="return confirm('Arsipkan produk/jasa ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-400 hover:underline cursor-pointer">Arsipkan</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada data produk/jasa.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($products->hasPages())
        <div class="p-4 border-t border-white/8">{{ $products->links('vendor.pagination.dark') }}</div>
    @endif
</div>
@endsection
