@extends('layouts.admin')

@section('title', 'Kategori Produk – Admin KPM')

@section('content')
<div>
    <h1 class="text-2xl font-bold text-white font-heading">Kategori Produk &amp; Jasa</h1>
    <p class="text-sm text-slate-400">Kelompokkan item katalog ke dalam tipe Jasa Servis (SERVICE) atau Barang Fisik (GOODS).</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Tambah Kategori</h2>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Kategori</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Slug (opsional, otomatis dari nama)</label>
                <input type="text" name="slug" value="{{ old('slug') }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Tipe</label>
                <select name="type" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    @foreach($types as $type)
                        <option value="{{ $type->value }}" {{ old('type') === $type->value ? 'selected' : '' }}>{{ $type->label() }} ({{ $type->value }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Deskripsi</label>
                <textarea name="description" rows="2" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">{{ old('description') }}</textarea>
            </div>
            <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                Simpan Kategori
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 glass-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Tipe</th>
                    <th class="px-4 py-3">Jumlah Item</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/8">
                @forelse($categories as $category)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-white">{{ $category->name }}</div>
                            <div class="text-xs text-slate-500">/{{ $category->slug }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-xs border {{ $category->isGoods() ? 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300' : 'border-brand-blue/40 bg-brand-blue/15 text-sky-300' }}">
                                {{ $category->type->value }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-400">{{ $category->products_count }} item</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.categories.edit', $category) }}" class="text-xs text-brand-blue hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Hapus kategori ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-400 hover:underline cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($categories->hasPages())
            <div class="p-4 border-t border-white/8">{{ $categories->links('vendor.pagination.dark') }}</div>
        @endif
    </div>
</div>
@endsection
