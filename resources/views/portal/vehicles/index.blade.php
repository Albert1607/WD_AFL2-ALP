@extends(auth()->user()->portalLayout())

@section('title', (auth()->user()->isMitra() ? 'Garasi Armada' : 'Mobil Saya') . ' – ' . config('bengkel.name'))

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white font-heading">{{ auth()->user()->isMitra() ? 'Garasi Armada Perusahaan' : 'Garasi Mobil Saya' }}</h1>
        <p class="text-sm text-slate-400">Kelola daftar kendaraan Anda dan buka bukti riwayat servis permanen per plat nomor.</p>
    </div>
    <a href="{{ route('portal.bookings.create') }}" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2.5">
        + Buat Booking Servis
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Tambah Kendaraan Baru</h2>
        <form method="POST" action="{{ route('portal.vehicles.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Model Kendaraan</label>
                <select name="vehicle_model_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    <option value="">-- Pilih Merk &amp; Model --</option>
                    @foreach($vehicleModels as $model)
                        <option value="{{ $model->vehicle_model_id }}" {{ old('vehicle_model_id') == $model->vehicle_model_id ? 'selected' : '' }}>
                            {{ $model->fullName() }}
                        </option>
                    @endforeach
                </select>
                @error('vehicle_model_id') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Nomor Plat</label>
                <input type="text" name="license_plate" value="{{ old('license_plate') }}" required maxlength="15" placeholder="Contoh: W 1842 AB" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white uppercase">
                @error('license_plate') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Catatan Unit (Opsional)</label>
                <textarea name="notes" rows="2" placeholder="Contoh: Mobil operasional pengiriman Gresik" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">{{ old('notes') }}</textarea>
            </div>
            <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                Tambahkan ke Garasi
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 glass-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Plat Nomor</th>
                    <th class="px-4 py-3">Model &amp; Catatan</th>
                    <th class="px-4 py-3">Riwayat Servis</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/8">
                @forelse($vehicles as $vehicle)
                    <tr>
                        <td class="px-4 py-3 font-bold text-white font-heading">{{ $vehicle->license_plate }}</td>
                        <td class="px-4 py-3">
                            <div class="text-white font-medium">{{ $vehicle->vehicleModel?->fullName() }}</div>
                            @if($vehicle->notes)
                                <div class="text-xs text-slate-500">{{ $vehicle->notes }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('portal.vehicles.history', $vehicle) }}" class="text-xs font-semibold text-emerald-400 hover:underline">
                                Lihat Riwayat ({{ $vehicle->sales_count }})
                            </a>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('portal.bookings.create', ['vehicle_id' => $vehicle->vehicle_id]) }}" class="text-xs text-sky-300 hover:underline">Booking</a>
                            <a href="{{ route('portal.vehicles.edit', $vehicle) }}" class="text-xs text-brand-blue hover:underline">Edit</a>
                            <form method="POST" action="{{ route('portal.vehicles.destroy', $vehicle) }}" class="inline" onsubmit="return confirm('Hapus kendaraan ini dari daftar aktif? Riwayat servis tetap tersimpan.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-red-400 hover:underline cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada kendaraan terdaftar di garasi Anda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
