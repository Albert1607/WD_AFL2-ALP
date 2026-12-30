@extends(auth()->user()->portalLayout())

@section('title', 'Booking Servis Online – ' . config('bengkel.name'))

@section('content')
<div class="max-w-3xl mx-auto glass-card p-6 sm:p-8 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-brand-blue font-semibold">Pemesanan Armada Online</span>
            <h1 class="text-2xl font-bold text-white font-heading">Buat Booking Servis Baru</h1>
        </div>
        <a href="{{ $csWaUrl }}" target="_blank" rel="noopener noreferrer" class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2">
            Tanya Estimasi CS via WhatsApp
        </a>
    </div>

    @if($vehicles->isEmpty())
        <div class="border border-amber-500/40 bg-amber-500/10 p-5 text-sm text-amber-200 space-y-3">
            <p>Anda belum mendaftarkan kendaraan di Garasi Armada. Tambahkan minimal 1 kendaraan terlebih dahulu sebelum melakukan booking.</p>
            <a href="{{ route('portal.vehicles.index') }}" class="inline-block bg-brand-blue text-white text-xs font-semibold px-4 py-2">
                + Daftarkan Kendaraan di Garasi
            </a>
        </div>
    @else
        @if($errors->any())
            <div class="border border-red-500/40 bg-red-500/10 p-4 text-xs text-red-300 space-y-1">
                @foreach($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('portal.bookings.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Pilih Kendaraan Armada</label>
                    <select name="vehicle_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2.5 text-sm text-white">
                        @foreach($vehicles as $vehicle)
                            <option value="{{ $vehicle->vehicle_id }}" {{ (int) old('vehicle_id', $preselectedVehicleId) === $vehicle->vehicle_id ? 'selected' : '' }}>
                                {{ $vehicle->displayLabel() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Tanggal Kedatangan</label>
                    <input type="date" name="booking_date" value="{{ old('booking_date', now()->addDay()->toDateString()) }}" min="{{ now()->toDateString() }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white">
                </div>
            </div>

            @if(! auth()->user()->phone_number)
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Nomor WhatsApp Anda (untuk notifikasi servis)</label>
                    <input type="tel" name="phone_number" value="{{ old('phone_number') }}" required placeholder="08xxxxxxxxxx" class="w-full bg-white/5 border border-amber-500/40 px-3 py-2.5 text-sm text-white">
                </div>
            @endif

            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-semibold uppercase tracking-wider text-slate-300">Pilih Jasa Servis &amp; Sparepart</label>
                    <button type="button" id="add-booking-item" class="text-xs font-semibold text-brand-blue hover:underline cursor-pointer">
                        + Tambah Baris Item
                    </button>
                </div>

                <div id="booking-items-container" class="space-y-2.5">
                    <div class="grid grid-cols-12 gap-2 booking-item-row">
                        <div class="col-span-9">
                            <select name="items[0][product_id]" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                                <option value="">-- Pilih Jasa / Sparepart --</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->product_id }}" {{ (int) $preselectedProductId === $product->product_id ? 'selected' : '' }}>
                                        [{{ $product->category?->type->value }}] {{ $product->name }} — {{ $product->priceFormatted() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-3">
                            <input type="number" name="items[0][quantity]" value="1" min="1" max="50" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Keluhan / Catatan Kendaraan</label>
                <textarea name="complaint" rows="3" placeholder="Jelaskan keluhan mesin, bunyi rem, jadwal servis berkala, dll..." class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">{{ old('complaint') }}</textarea>
            </div>

            <x-turnstile />

            <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-3 cursor-pointer">
                Kirim Booking Servis
            </button>
        </form>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const addBtn = document.getElementById('add-booking-item');
    const container = document.getElementById('booking-items-container');
    if (!addBtn || !container) return;

    let idx = 1;
    addBtn.addEventListener('click', () => {
        const firstRow = container.querySelector('.booking-item-row');
        const clone = firstRow.cloneNode(true);
        clone.querySelector('select').name = `items[${idx}][product_id]`;
        clone.querySelector('select').selectedIndex = 0;
        clone.querySelector('input').name = `items[${idx}][quantity]`;
        clone.querySelector('input').value = 1;
        container.appendChild(clone);
        idx++;
    });
});
</script>
@endpush
@endsection
