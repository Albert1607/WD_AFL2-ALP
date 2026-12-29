@extends('layouts.admin')

@section('title', 'Kendaraan & Riwayat Per Plat – Admin KPM')

@section('content')
<div>
    <h1 class="text-2xl font-bold text-white font-heading">Kendaraan Pelanggan &amp; Riwayat Per Plat Nomor</h1>
    <p class="text-sm text-slate-400">Kelola data kendaraan pelanggan/armada mitra dan buka bukti riwayat servis permanen per plat nomor.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Daftarkan Kendaraan Baru</h2>
        <form method="POST" action="{{ route('admin.vehicles.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Pemilik (Mitra / Pelanggan)</label>
                <select name="user_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    <option value="">-- Pilih Pemilik --</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->user_id }}" {{ old('user_id') == $customer->user_id ? 'selected' : '' }}>
                            {{ $customer->name }} ({{ $customer->phone_number ?? $customer->username }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Model Kendaraan</label>
                <select name="vehicle_model_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    <option value="">-- Pilih Model --</option>
                    @foreach($vehicleModels as $model)
                        <option value="{{ $model->vehicle_model_id }}" {{ old('vehicle_model_id') == $model->vehicle_model_id ? 'selected' : '' }}>
                            {{ $model->fullName() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Nomor Plat</label>
                <input type="text" name="license_plate" value="{{ old('license_plate') }}" required maxlength="15" placeholder="W 1234 AB" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white uppercase">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Catatan (Opsional)</label>
                <textarea name="notes" rows="2" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">{{ old('notes') }}</textarea>
            </div>
            <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                Simpan Kendaraan
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 space-y-4">
        <div class="glass-card p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex gap-2 text-xs">
                <a href="{{ route('admin.vehicles.index') }}" class="px-3 py-1.5 {{ ! $showTrashed ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Aktif</a>
                <a href="{{ route('admin.vehicles.index', ['trashed' => 1]) }}" class="px-3 py-1.5 {{ $showTrashed ? 'bg-amber-600 text-white' : 'bg-white/5 text-slate-300' }}">Arsip</a>
            </div>
            <form method="GET" action="{{ route('admin.vehicles.index') }}" class="flex gap-2">
                @if($showTrashed) <input type="hidden" name="trashed" value="1"> @endif
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari plat nomor / pemilik..." class="bg-white/5 border border-white/15 px-3 py-1.5 text-xs text-white">
                <button type="submit" class="bg-white/10 hover:bg-brand-blue text-white text-xs font-semibold px-3 py-1.5 cursor-pointer">Cari</button>
            </form>
        </div>

        <div class="glass-card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Plat Nomor</th>
                        <th class="px-4 py-3">Model</th>
                        <th class="px-4 py-3">Pemilik</th>
                        <th class="px-4 py-3">Riwayat</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/8">
                    @forelse($vehicles as $vehicle)
                        <tr>
                            <td class="px-4 py-3 font-bold text-white font-heading">{{ $vehicle->license_plate }}</td>
                            <td class="px-4 py-3 text-slate-300">{{ $vehicle->vehicleModel?->fullName() }}</td>
                            <td class="px-4 py-3 text-xs text-slate-400">{{ $vehicle->user?->name }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.vehicles.history', $vehicle->vehicle_id) }}" class="text-xs font-semibold text-emerald-400 hover:underline">
                                    Lihat Riwayat ({{ $vehicle->sales_count }})
                                </a>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                @if($showTrashed)
                                    <form method="POST" action="{{ route('admin.vehicles.restore', $vehicle->vehicle_id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-xs text-emerald-400 hover:underline cursor-pointer">Pulihkan</button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.vehicles.edit', $vehicle) }}" class="text-xs text-brand-blue hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('admin.vehicles.destroy', $vehicle) }}" class="inline" onsubmit="return confirm('Arsipkan kendaraan ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs text-red-400 hover:underline cursor-pointer">Arsipkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada kendaraan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if($vehicles->hasPages())
                <div class="p-4 border-t border-white/8">{{ $vehicles->links('vendor.pagination.dark') }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
