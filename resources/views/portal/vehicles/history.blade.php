@extends(auth()->user()->portalLayout())

@section('title', 'Riwayat Servis ' . $vehicle->license_plate . ' – ' . config('bengkel.name'))

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <span class="text-xs uppercase tracking-widest text-brand-blue font-semibold">Bukti Riwayat Layanan Permanen</span>
        <h1 class="text-2xl font-bold text-white font-heading">{{ $vehicle->license_plate }} — {{ $vehicle->vehicleModel?->fullName() }}</h1>
        <p class="text-sm text-slate-400">Seluruh riwayat servis &amp; penggantian sparepart yang pernah dikerjakan di Kardi Putra Motor.</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('portal.bookings.create', ['vehicle_id' => $vehicle->vehicle_id]) }}" class="bg-brand-blue hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2">
            + Booking Unit Ini
        </a>
        <a href="{{ route('portal.vehicles.index') }}" class="glass-card px-4 py-2 text-xs font-semibold text-white hover:bg-white/10">← Kembali</a>
    </div>
</div>

<div class="glass-card overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
            <tr>
                <th class="px-4 py-3">Tanggal &amp; Order</th>
                <th class="px-4 py-3">Item Jasa / Sparepart</th>
                <th class="px-4 py-3">Odometer</th>
                <th class="px-4 py-3">Total</th>
                <th class="px-4 py-3">Status &amp; Testimoni</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/8">
            @forelse($sales as $sale)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-white">{{ ($sale->service_completed_at ?? $sale->created_at)->format('d M Y') }}</div>
                        <a href="{{ route('portal.orders.show', $sale) }}" class="text-xs text-brand-blue hover:underline">{{ $sale->orderCode() }}</a>
                    </td>
                    <td class="px-4 py-3">
                        <ul class="text-xs text-slate-300 space-y-0.5">
                            @foreach($sale->items as $item)
                                <li>• {{ $item->product?->name ?? 'Item' }} × {{ $item->quantity }}</li>
                            @endforeach
                        </ul>
                        @if($sale->next_service_estimate)
                            <div class="text-[11px] text-sky-300 mt-1">Estimasi servis berikutnya: {{ $sale->next_service_estimate->format('d M Y') }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-300">
                        {{ $sale->service_mileage ? number_format($sale->service_mileage, 0, ',', '.') . ' km' : '-' }}
                    </td>
                    <td class="px-4 py-3 font-semibold text-white">Rp {{ number_format((float) $sale->total_amount, 0, ',', '.') }}</td>
                    <td class="px-4 py-3 space-y-1.5">
                        <div>
                            <span class="px-2 py-0.5 text-[10px] font-semibold uppercase border {{ $sale->status->badgeClass() }}">
                                {{ $sale->status->value }}
                            </span>
                        </div>
                        @if($sale->testimonial)
                            <div class="text-amber-400 text-xs">{{ str_repeat('★', $sale->testimonial->rating) }}</div>
                        @elseif($sale->canReceiveTestimonial())
                            <a href="{{ route('portal.testimonials.create', $sale) }}" class="inline-block text-xs font-semibold text-brand-blue hover:underline">
                                Beri Testimoni →
                            </a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat layanan untuk unit ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
