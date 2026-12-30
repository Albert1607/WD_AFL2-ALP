@extends('layouts.client')

@section('title', 'Dashboard Pelanggan – ' . config('bengkel.name'))

@section('content')
{{-- Personal Welcome Header --}}
<div class="glass-card p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6 border-l-2 border-l-brand-blue">
    <div class="space-y-1.5">
        <span class="text-xs font-semibold uppercase tracking-widest text-brand-blue">Akun Pelanggan Pribadi</span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-heading">Halo, {{ $user->name }}!</h1>
        <p class="text-sm text-slate-400">
            Pantau status servis mobil Anda, simpan riwayat perawatan per plat nomor, dan booking jadwal dengan mudah.
        </p>
    </div>
    <div class="flex flex-wrap gap-3 shrink-0">
        <a href="{{ route('portal.bookings.create') }}"
           class="bg-brand-blue hover:bg-blue-700 text-white text-xs font-semibold px-5 py-3 transition-colors">
            + Booking Servis Baru
        </a>
        <a href="{{ route('portal.vehicles.index') }}"
           class="glass-card hover:bg-white/12 text-white text-xs font-semibold px-5 py-3 transition-colors">
            Kelola Mobil Saya
        </a>
        <a href="{{ $csWaUrl }}" target="_blank" rel="noopener noreferrer"
           class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-5 py-3 transition-colors">
            Chat WhatsApp
        </a>
    </div>
</div>

{{-- Simple Personal Overview Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="glass-card p-5">
        <div class="text-xs uppercase tracking-wider text-slate-400">Mobil Terdaftar</div>
        <div class="text-2xl font-extrabold text-white font-heading mt-1">{{ $vehicles->count() }} Unit</div>
        <a href="{{ route('portal.vehicles.index') }}" class="text-xs text-brand-blue hover:underline mt-1 inline-block">Lihat garasi saya →</a>
    </div>
    <div class="glass-card p-5">
        <div class="text-xs uppercase tracking-wider text-slate-400">Total Servis Selesai</div>
        <div class="text-2xl font-extrabold text-emerald-400 font-heading mt-1">{{ $completedCount }} Kali</div>
        <div class="text-xs text-slate-500 mt-1">Riwayat permanen tersimpan</div>
    </div>
    <div class="glass-card p-5">
        <div class="text-xs uppercase tracking-wider text-slate-400">Jadwal Servis Terdekat</div>
        @if($reminders->isNotEmpty())
            @php $nextRem = $reminders->first(); @endphp
            <div class="text-lg font-extrabold text-sky-300 font-heading mt-1">{{ $nextRem['sale']->next_service_estimate->format('d M Y') }}</div>
            <div class="text-xs text-slate-400 mt-1">{{ $nextRem['sale']->vehicle?->license_plate }}</div>
        @else
            <div class="text-lg font-bold text-slate-500 font-heading mt-1">Belum ada jadwal</div>
            <div class="text-xs text-slate-500 mt-1">Muncul otomatis setelah servis</div>
        @endif
    </div>
</div>

{{-- Active Service Progress + Upcoming Reminder --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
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
                    <span class="text-xs font-semibold uppercase tracking-widest text-brand-blue">Servis Sedang Berjalan · {{ $activeOrder->orderCode() }}</span>
                    <h2 class="text-lg font-bold text-white font-heading mt-1">
                        {{ $activeOrder->vehicle?->displayLabel() ?? 'Pembelian Sparepart' }}
                    </h2>
                </div>
                <span class="px-3 py-1 text-xs font-bold uppercase border {{ $activeOrder->status->badgeClass() }}">
                    {{ $activeOrder->status->label() }}
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs font-semibold">
                @foreach([1 => 'Booking', 2 => 'Deposit OK', 3 => 'Dikerjakan', 4 => 'Selesai'] as $idx => $label)
                    <div class="px-2 py-2.5 border {{ $currentStep > $idx ? 'border-emerald-500/50 bg-emerald-500/15 text-emerald-300' : ($currentStep === $idx ? 'border-brand-blue bg-brand-blue/20 text-white' : 'border-white/10 bg-white/5 text-slate-500') }}">
                        {{ $currentStep > $idx ? '✓ ' : ($currentStep === $idx ? '● ' : '') }}{{ $label }}
                    </div>
                @endforeach
            </div>

            <div class="bg-white/5 border border-white/10 p-4 space-y-1.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-400">Estimasi / Total Tagihan</span>
                    <span class="font-bold text-white">Rp {{ number_format((float) $activeOrder->total_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Sudah Dibayar</span>
                    <span class="font-semibold text-emerald-400">Rp {{ number_format($verifiedPaid, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between pt-2 border-t border-white/10">
                    <span class="text-slate-300 font-medium">Sisa Pembayaran</span>
                    <span class="font-bold text-brand-blue">Rp {{ number_format($remaining, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <a href="{{ route('portal.orders.show', $activeOrder) }}" class="bg-brand-blue hover:bg-blue-700 text-white text-xs font-semibold px-5 py-2.5">
                    {{ $remaining > 0 ? 'Upload Bukti Transfer BCA' : 'Lihat Detail Servis' }}
                </a>
                <a href="{{ $csWaUrl }}" target="_blank" rel="noopener noreferrer" class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-5 py-2.5">
                    Tanya Mekanik via WA
                </a>
            </div>
        @else
            <div class="py-4 space-y-3">
                <span class="text-xs font-semibold uppercase tracking-widest text-brand-blue">Status Servis Saya</span>
                <h2 class="text-lg font-bold text-white font-heading">Belum Ada Booking Aktif</h2>
                <p class="text-sm text-slate-400">Ingin ganti oli, tune up, atau cek kaki-kaki? Pilih layanan dari katalog atau langsung buat booking sekarang.</p>
                <div class="flex flex-wrap gap-3 pt-1">
                    <a href="{{ route('products.index') }}" class="bg-brand-blue hover:bg-blue-700 text-white text-xs font-semibold px-5 py-2.5">
                        Pilih Layanan &amp; Sparepart
                    </a>
                    <a href="{{ route('portal.bookings.create') }}" class="glass-card hover:bg-white/12 text-white text-xs font-semibold px-5 py-2.5">
                        Langsung Booking →
                    </a>
                </div>
            </div>
        @endif
    </div>

    <div class="lg:col-span-5 glass-card p-6 space-y-4">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-emerald-400">Pengingat Servis Berkala</span>
            <h2 class="text-base font-bold text-white font-heading mt-1">Jadwal Perawatan Mobil Saya</h2>
        </div>

        <div class="space-y-3">
            @forelse($reminders as $reminder)
                @php $remSale = $reminder['sale']; @endphp
                <div class="bg-white/5 border border-white/10 p-4 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-semibold text-white text-sm">{{ $remSale->vehicle?->displayLabel() }}</div>
                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase border {{ $reminder['is_overdue'] ? 'border-red-500/50 bg-red-500/15 text-red-300' : 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300' }}">
                            {{ $reminder['is_overdue'] ? 'Lewat ' . abs($reminder['days_remaining']) . ' hari' : $reminder['days_remaining'] . ' hari lagi' }}
                        </span>
                    </div>
                    <div class="text-xs text-sky-300">Estimasi berikutnya: {{ $remSale->next_service_estimate->format('d M Y') }}</div>
                </div>
            @empty
                <p class="text-xs text-slate-500 py-3">Belum ada jadwal perawatan mendatang. Pengingat akan muncul otomatis setelah servis selesai.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Personal Service History --}}
<div class="glass-card p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-white font-heading">Riwayat Servis Mobil Saya</h2>
            <p class="text-xs text-slate-400">Catatan lengkap jasa &amp; sparepart yang pernah dikerjakan di Kardi Putra Motor.</p>
        </div>
        @if($vehicles->count() > 1)
            <form method="GET" action="{{ route('portal.client.dashboard') }}">
                <select name="vehicle_id" onchange="this.form.submit()" class="bg-[#11151c] border border-white/15 px-3 py-2 text-xs text-white">
                    <option value="">Semua Mobil ({{ $vehicles->count() }})</option>
                    @foreach($vehicles as $v)
                        <option value="{{ $v->vehicle_id }}" {{ $selectedVehicleId === $v->vehicle_id ? 'selected' : '' }}>
                            {{ $v->license_plate }} — {{ $v->vehicleModel?->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Order &amp; Tanggal</th>
                    <th class="px-4 py-3">Mobil</th>
                    <th class="px-4 py-3">Layanan / Sparepart</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status &amp; Ulasan</th>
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
                                <span class="text-slate-400">Pembelian Sparepart</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-300">
                            {{ $order->items->map(fn ($i) => ($i->product?->name ?? 'Item') . ' ×' . $i->quantity)->implode(', ') }}
                        </td>
                        <td class="px-4 py-3 font-semibold text-white whitespace-nowrap">
                            Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap space-y-1">
                            <div>
                                <span class="px-2 py-0.5 text-[10px] font-semibold uppercase border {{ $order->status->badgeClass() }}">
                                    {{ $order->status->label() }}
                                </span>
                            </div>
                            @if($order->testimonial)
                                <div class="text-amber-400 text-xs">{{ str_repeat('★', $order->testimonial->rating) }}</div>
                            @elseif($order->canReceiveTestimonial())
                                <a href="{{ route('portal.testimonials.create', $order) }}" class="inline-block text-xs font-semibold text-brand-blue hover:underline">
                                    Beri Ulasan →
                                </a>
                            @else
                                <a href="{{ route('portal.orders.show', $order) }}" class="inline-block text-xs text-slate-400 hover:text-white">Detail →</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Anda belum memiliki riwayat servis.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
        <div class="pt-2">{{ $orders->links('vendor.pagination.dark') }}</div>
    @endif
</div>
@endsection
