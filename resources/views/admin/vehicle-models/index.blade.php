@extends('layouts.admin')

@section('title', 'Model Kendaraan – Admin KPM')

@section('content')
<div>
    <h1 class="text-2xl font-bold text-white font-heading">Master Model Kendaraan</h1>
    <p class="text-sm text-slate-400">Kelola daftar model mobil berdasarkan merk (contoh: Toyota Innova Zenix, Mitsubishi L300).</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Tambah Model Baru</h2>
        <form method="POST" action="{{ route('admin.vehicle-models.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Merk Kendaraan</label>
                <select name="brand_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    <option value="">-- Pilih Merk --</option>
                    @foreach($vehicleBrands as $brand)
                        <option value="{{ $brand->brand_id }}" {{ old('brand_id') == $brand->brand_id ? 'selected' : '' }}>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Model</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Innova Zenix" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                Simpan Model
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 glass-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Merk</th>
                    <th class="px-4 py-3">Nama Model</th>
                    <th class="px-4 py-3">Unit Terdaftar</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/8">
                @forelse($models as $model)
                    <tr>
                        <td class="px-4 py-3 text-slate-300">{{ $model->brand?->name }}</td>
                        <td class="px-4 py-3 font-semibold text-white">{{ $model->name }}</td>
                        <td class="px-4 py-3 text-xs text-slate-400">{{ $model->vehicles_count }} unit</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.vehicle-models.edit', $model) }}" class="text-xs text-brand-blue hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.vehicle-models.destroy', $model) }}" class="inline" onsubmit="return confirm('Hapus model kendaraan ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-400 hover:underline cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada model kendaraan.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($models->hasPages())
            <div class="p-4 border-t border-white/8">{{ $models->links('vendor.pagination.dark') }}</div>
        @endif
    </div>
</div>
@endsection
