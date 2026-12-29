@extends('layouts.admin')

@section('title', 'Kelola Supplier ' . $supplier->name . ' – Admin KPM')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white font-heading">{{ $supplier->name }}</h1>
        <p class="text-sm text-slate-400">Edit informasi supplier dan atur katalog harga beli (supplier_products) beserta minimum order.</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.purchases.create', ['supplier_id' => $supplier->supplier_id]) }}" class="bg-brand-blue hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2">
            + Buat PO ke Supplier Ini
        </a>
        <a href="{{ route('admin.suppliers.index') }}" class="glass-card px-4 py-2 text-xs text-white hover:bg-white/10">← Kembali</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Profil Supplier</h2>
        <form method="POST" action="{{ route('admin.suppliers.update', $supplier) }}" class="space-y-3.5">
            @csrf @method('PUT')
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Nama Supplier</label>
                <input type="text" name="name" value="{{ old('name', $supplier->name) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">No. Telepon / WA</label>
                <input type="text" name="phone_number" value="{{ old('phone_number', $supplier->phone_number) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Alamat</label>
                <input type="text" name="address" value="{{ old('address', $supplier->address) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Catatan</label>
                <textarea name="notes" rows="3" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">{{ old('notes', $supplier->notes) }}</textarea>
            </div>
            <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                Simpan Profil
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 space-y-6">
        <div class="glass-card p-6 space-y-4">
            <h2 class="text-base font-bold text-white font-heading">Tambah / Update Produk Pemasok (supplier_products)</h2>
            <form method="POST" action="{{ route('admin.suppliers.products.store', $supplier) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-5">
                    <label class="block text-xs text-slate-300 mb-1">Produk Barang (GOODS)</label>
                    <select name="product_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-xs text-white">
                        @foreach($goodsProducts as $p)
                            <option value="{{ $p->product_id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs text-slate-300 mb-1">Harga Beli (Rp)</label>
                    <input type="number" step="500" min="0" name="purchase_price" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-xs text-white">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs text-slate-300 mb-1">Min. Order</label>
                    <input type="number" min="1" name="min_order" value="5" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-xs text-white">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-xs font-semibold py-2 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>

        <div class="glass-card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Produk Barang</th>
                        <th class="px-4 py-3">Harga Beli</th>
                        <th class="px-4 py-3">Min. Order</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/8">
                    @forelse($supplier->supplierProducts as $sp)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-white">{{ $sp->product?->name }}</td>
                            <td class="px-4 py-3 text-emerald-300 font-semibold">Rp {{ number_format((float) $sp->purchase_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-xs text-slate-300">{{ $sp->min_order }} unit</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.suppliers.products.destroy', [$supplier, $sp]) }}" onsubmit="return confirm('Hapus item ini dari katalog supplier?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-red-400 hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada produk pada katalog supplier ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
