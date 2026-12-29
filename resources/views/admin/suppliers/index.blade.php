@extends('layouts.admin')

@section('title', 'Master Supplier – Admin KPM')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white font-heading">Master Supplier &amp; Katalog Harga Beli</h1>
        <p class="text-sm text-slate-400">Kelola data pemasok sparepart/oli beserta harga beli &amp; minimum order untuk rekomendasi restock termurah.</p>
    </div>
    <div class="flex gap-2 text-xs">
        <a href="{{ route('admin.suppliers.index') }}" class="px-3.5 py-2 {{ ! $showTrashed ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Aktif</a>
        <a href="{{ route('admin.suppliers.index', ['trashed' => 1]) }}" class="px-3.5 py-2 {{ $showTrashed ? 'bg-amber-600 text-white' : 'bg-white/5 text-slate-300' }}">Arsip</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Tambah Supplier Baru</h2>
        <form method="POST" action="{{ route('admin.suppliers.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Nama Supplier</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Nomor Telepon / WA</label>
                <input type="text" name="phone_number" value="{{ old('phone_number') }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Alamat</label>
                <input type="text" name="address" value="{{ old('address') }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Catatan (Opsional)</label>
                <textarea name="notes" rows="2" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">{{ old('notes') }}</textarea>
            </div>
            <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                Simpan Supplier
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 glass-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Supplier</th>
                    <th class="px-4 py-3">Kontak</th>
                    <th class="px-4 py-3">Katalog &amp; PO</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/8">
                @forelse($suppliers as $supplier)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-white">{{ $supplier->name }}</div>
                            <div class="text-xs text-slate-500">{{ $supplier->address }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-300">{{ $supplier->phone_number }}</td>
                        <td class="px-4 py-3 text-xs text-slate-400">
                            {{ $supplier->supplier_products_count }} produk · {{ $supplier->purchases_count }} PO
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            @if($showTrashed)
                                <form method="POST" action="{{ route('admin.suppliers.restore', $supplier->supplier_id) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs text-emerald-400 hover:underline cursor-pointer">Pulihkan</button>
                                </form>
                            @else
                                <a href="{{ route('admin.suppliers.edit', $supplier) }}" class="text-xs text-brand-blue hover:underline">Kelola &amp; Harga Beli</a>
                                <form method="POST" action="{{ route('admin.suppliers.destroy', $supplier) }}" class="inline" onsubmit="return confirm('Arsipkan supplier ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-red-400 hover:underline cursor-pointer">Arsipkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada data supplier.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($suppliers->hasPages())
            <div class="p-4 border-t border-white/8">{{ $suppliers->links('vendor.pagination.dark') }}</div>
        @endif
    </div>
</div>
@endsection
