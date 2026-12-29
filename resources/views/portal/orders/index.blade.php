@extends('layouts.portal')

@section('title', 'Pesanan & Tracking – Portal Mitra KPM')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Left: Active Order Tracker (SRS Mockup 2) --}}
    <div class="lg:col-span-7 glass-card p-6 space-y-5">
        @if($activeOrder)
            @php
                $steps = ['BOOKING' => 1, 'QUEUED' => 2, 'IN_PROGRESS' => 3, 'COMPLETED' => 4];
                $currentStep = $steps[$activeOrder->status->value] ?? 1;
                $verifiedPaid = $activeOrder->verifiedPaidAmount();
                $remaining = $activeOrder->remainingAmount();
            @endphp
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-widest text-brand-blue">ORDER AKTIF {{ $activeOrder->orderCode() }}</span>
                    <h1 class="text-xl font-bold text-white font-heading mt-1">
                        {{ $activeOrder->vehicle?->displayLabel() ?? 'Pembelian Sparepart' }}
                    </h1>
                </div>
                <span class="px-3 py-1 text-xs font-bold uppercase border {{ $activeOrder->status->badgeClass() }}">
                    {{ $activeOrder->status->value }}
                </span>
            </div>

            {{-- 4-step progress tracker --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs font-semibold">
                @foreach([1 => 'Booking', 2 => 'Deposit Verified', 3 => 'Dikerjakan', 4 => 'Selesai'] as $idx => $label)
                    <div class="px-2 py-2.5 border {{ $currentStep > $idx ? 'border-emerald-500/50 bg-emerald-500/15 text-emerald-300' : ($currentStep === $idx ? 'border-brand-blue bg-brand-blue/20 text-white' : 'border-white/10 bg-white/5 text-slate-500') }}">
                        {{ $currentStep > $idx ? '✓ ' : ($currentStep === $idx ? '● ' : '') }}{{ $label }}
                    </div>
                @endforeach
            </div>

            {{-- Payment summary --}}
            <div class="bg-white/5 border border-white/10 p-4 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-400">Total Tagihan</span>
                    <span class="font-bold text-white">Rp {{ number_format((float) $activeOrder->total_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Terbayar (Verified)</span>
                    <span class="font-semibold text-emerald-400">Rp {{ number_format($verifiedPaid, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between pt-2 border-t border-white/10">
                    <span class="text-slate-300 font-medium">Sisa Pelunasan</span>
                    <span class="font-bold text-brand-blue">Rp {{ number_format($remaining, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <a href="{{ route('portal.orders.show', $activeOrder) }}" class="bg-brand-blue hover:bg-blue-700 text-white text-xs font-semibold px-5 py-2.5">
                    {{ $remaining > 0 ? 'Upload Bukti Bayar (BCA) & Detail' : 'Lihat Detail Order' }}
                </a>
                <a href="{{ $csWaUrl }}" target="_blank" rel="noopener noreferrer" class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-5 py-2.5">
                    Konfirmasi via wa.me
                </a>
            </div>
        @else
            <div class="py-6 space-y-4">
                <span class="text-xs font-semibold uppercase tracking-widest text-brand-blue">Status Pengerjaan</span>
                <h1 class="text-xl font-bold text-white font-heading">Tidak Ada Order Aktif Saat Ini</h1>
                <p class="text-sm text-slate-400">Semua armada Anda dalam kondisi siap operasional. Buat booking servis online kapan saja atau konsultasikan estimasi ke CS.</p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('portal.bookings.create') }}" class="bg-brand-blue hover:bg-blue-700 text-white text-xs font-semibold px-5 py-2.5">
                        + Buat Booking Servis Baru
                    </a>
                    <a href="{{ $csWaUrl }}" target="_blank" rel="noopener noreferrer" class="glass-card hover:bg-white/12 text-white text-xs font-semibold px-5 py-2.5">
                        Tanya Estimasi CS via wa.me
                    </a>
                </div>
            </div>
        @endif
    </div>

    {{-- Right: Predictive Periodic Service Reminders (W-11) --}}
    <div class="lg:col-span-5 glass-card p-6 space-y-4">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-emerald-400">Prediksi Servis Berkala Otomatis</span>
            <h2 class="text-lg font-bold text-white font-heading mt-1">Pengingat Armada Mendatang</h2>
        </div>

        <div class="space-y-3">
            @forelse($reminders as $reminder)
                @php $remSale = $reminder['sale']; @endphp
                <div class="bg-white/5 border border-white/10 p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-semibold text-white text-sm">{{ $remSale->vehicle?->displayLabel() }}</div>
                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase border {{ $reminder['is_overdue'] ? 'border-red-500/50 bg-red-500/15 text-red-300' : ($reminder['is_due_soon'] ? 'border-amber-500/50 bg-amber-500/15 text-amber-300' : 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300') }}">
                            @if($reminder['is_overdue'])
                                Terlambat {{ abs($reminder['days_remaining']) }} Hari
                            @elseif($reminder['days_remaining'] === 0)
                                Hari Ini
                            @else
                                {{ $reminder['days_remaining'] }} Hari Lagi
                            @endif
                        </span>
                    </div>
                    <div class="text-xs text-slate-400">
                        Terakhir: {{ $remSale->items->map(fn ($i) => $i->product?->name)->filter()->take(2)->implode(', ') }}
                        @if($remSale->service_mileage)
                            ({{ number_format($remSale->service_mileage, 0, ',', '.') }} km)
                        @endif
                    </div>
                    <div class="text-xs text-sky-300">Estimasi berikutnya: {{ $remSale->next_service_estimate->format('d M Y') }}</div>
                </div>
            @empty
                <div class="text-xs text-slate-500 py-4">Belum ada jadwal prediksi servis berkala. Prediksi otomatis muncul setelah servis berkala selesai.</div>
            @endforelse
        </div>

        <a href="{{ route('portal.bookings.create') }}" class="block w-full text-center border border-white/15 bg-white/5 hover:bg-brand-blue hover:border-brand-blue text-white text-xs font-semibold py-2.5 transition-colors">
            + Buat Booking Servis Baru
        </a>
    </div>
</div>

{{-- Bottom: Riwayat Layanan Kendaraan per Plat Nomor (W-10) --}}
<div class="glass-card p-6 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-white font-heading">Riwayat Layanan Kendaraan (Bukti Historis Per Plat Nomor)</h2>
            <p class="text-xs text-slate-400">Filter berdasarkan armada untuk melihat bukti layanan lengkap dan mengirim ulasan terverifikasi.</p>
        </div>
        <form method="GET" action="{{ route('portal.orders.index') }}" class="flex items-center gap-2">
            <select name="vehicle_id" onchange="this.form.submit()" class="bg-[#11151c] border border-white/15 px-3 py-2 text-xs text-white">
                <option value="">Semua Armada ({{ $vehicles->count() }})</option>
                @foreach($vehicles as $v)
                    <option value="{{ $v->vehicle_id }}" {{ $selectedVehicleId === $v->vehicle_id ? 'selected' : '' }}>
                        {{ $v->license_plate }} — {{ $v->vehicleModel?->name }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Order &amp; Tanggal</th>
                    <th class="px-4 py-3">Plat &amp; Model</th>
                    <th class="px-4 py-3">Item Jasa / Sparepart</th>
                    <th class="px-4 py-3">KM</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status &amp; Testimoni</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/8">
                @forelse($orders as $order)
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('portal.orders.show', $order) }}" class="font-semibold text-brand-blue hover:underline">{{ $order->orderCode() }}</a>
                            <div class="text-xs text-slate-500">{{ ($order->service_completed_at ?? $order->created_at)->format('d M Y') }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            @if($order->vehicle)
                                <a href="{{ route('portal.vehicles.history', $order->vehicle) }}" class="font-semibold text-white hover:text-brand-blue">{{ $order->vehicle->license_plate }}</a>
                                <div class="text-slate-500">{{ $order->vehicle->vehicleModel?->fullName() }}</div>
                            @else
                                <span class="text-slate-400">Non-Servis</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-300">
                            {{ $order->items->map(fn ($i) => ($i->product?->name ?? 'Item') . ' ×' . $i->quantity)->implode(', ') }}
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-400">
                            {{ $order->service_mileage ? number_format($order->service_mileage, 0, ',', '.') . ' km' : '-' }}
                        </td>
                        <td class="px-4 py-3 font-semibold text-white whitespace-nowrap">
                            Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap space-y-1">
                            <div>
                                <span class="px-2 py-0.5 text-[10px] font-semibold uppercase border {{ $order->status->badgeClass() }}">
                                    {{ $order->status->value }}
                                </span>
                            </div>
                            @if($order->testimonial)
                                <div class="text-amber-400 text-xs">{{ str_repeat('★', $order->testimonial->rating) }}</div>
                            @elseif($order->canReceiveTestimonial())
                                <a href="{{ route('portal.testimonials.create', $order) }}" class="inline-block text-xs font-semibold text-brand-blue hover:underline">
                                    Beri Review (Publik/Anonim)
                                </a>
                            @else
                                <a href="{{ route('portal.orders.show', $order) }}" class="inline-block text-xs text-slate-400 hover:text-white">Detail →</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
        <div class="pt-2">{{ $orders->links('vendor.pagination.dark') }}</div>
    @endif
</div>
@endsection
