@extends('layouts.admin')

@section('title', 'Master Merk (Brands) – Admin KPM')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white font-heading">Master Merk (Brands)</h1>
        <p class="text-sm text-slate-400">Kelola merk kendaraan &amp; merk sparepart/oli beserta logo showcase beranda.</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Tambah Merk Baru</h2>
        <form method="POST" action="{{ route('admin.brands.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Merk</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white focus:border-brand-blue focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Tipe Merk</label>
                <select name="type" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white focus:border-brand-blue focus:outline-none">
                    @foreach($types as $type)
                        <option value="{{ $type->value }}" {{ old('type') === $type->value ? 'selected' : '' }}>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Deskripsi</label>
                <textarea name="description" rows="2" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white focus:border-brand-blue focus:outline-none">{{ old('description') }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Logo (Opsional, maks 1 MB)</label>
                <input type="file" name="logo" accept="image/*" class="w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3 file:border-0 file:bg-brand-blue file:text-white">
            </div>
            <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                Simpan Merk
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 glass-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Logo &amp; Nama</th>
                    <th class="px-4 py-3">Tipe</th>
                    <th class="px-4 py-3">Model / Produk</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/8">
                @forelse($brands as $brand)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @if($brand->logoUrl())
                                    <img src="{{ $brand->logoUrl() }}" alt="{{ $brand->name }}" class="w-10 h-8 object-contain bg-white/5 p-1">
                                @endif
                                <div>
                                    <div class="font-semibold text-white">{{ $brand->name }}</div>
                                    <div class="text-xs text-slate-500 line-clamp-1">{{ $brand->description }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-xs border border-white/15 bg-white/5 text-slate-300">{{ $brand->type->label() }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-400">
                            {{ $brand->vehicle_models_count }} model · {{ $brand->products_count }} produk
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.brands.edit', $brand) }}" class="text-xs text-brand-blue hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" class="inline" onsubmit="return confirm('Hapus merk ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-400 hover:underline cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada data merk.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($brands->hasPages())
            <div class="p-4 border-t border-white/8">{{ $brands->links('vendor.pagination.dark') }}</div>
        @endif
    </div>
</div>
@endsection
