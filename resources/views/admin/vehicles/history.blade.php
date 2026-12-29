@extends('layouts.admin')

@section('title', 'Riwayat Servis ' . $vehicle->license_plate . ' – Admin KPM')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <span class="text-xs uppercase tracking-widest text-brand-blue font-semibold">Bukti Riwayat Layanan Permanen</span>
        <h1 class="text-2xl font-bold text-white font-heading">{{ $vehicle->license_plate }} — {{ $vehicle->vehicleModel?->fullName() }}</h1>
        <p class="text-sm text-slate-400">Pemilik: {{ $vehicle->user?->name }} ({{ $vehicle->user?->phone_number ?? '-' }})</p>
    </div>
    <a href="{{ route('admin.vehicles.index') }}" class="glass-card px-4 py-2 text-xs font-semibold text-white hover:bg-white/10">← Kembali ke Daftar Kendaraan</a>
</div>

<div class="glass-card overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
            <tr>
                <th class="px-4 py-3">Order &amp; Tanggal</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">KM</th>
                <th class="px-4 py-3">Rincian Jasa &amp; Sparepart</th>
                <th class="px-4 py-3">Total &amp; Estimasi Berikutnya</th>
                <th class="px-4 py-3 text-right">Detail</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-white/8">
            @forelse($sales as $sale)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-white">{{ $sale->orderCode() }}</div>
                        <div class="text-xs text-slate-400">{{ ($sale->service_completed_at ?? $sale->created_at)->format('d M Y') }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 text-[10px] font-semibold uppercase border {{ $sale->status->badgeClass() }}">
                            {{ $sale->status->value }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-300">
                        {{ $sale->service_mileage ? number_format($sale->service_mileage, 0, ',', '.') . ' km' : '-' }}
                    </td>
                    <td class="px-4 py-3">
                        <ul class="text-xs text-slate-300 space-y-0.5">
                            @foreach($sale->items as $item)
                                <li>• {{ $item->product?->name ?? 'Item' }} × {{ $item->quantity }}</li>
                            @endforeach
                        </ul>
                        @if($sale->complaint)
                            <div class="text-[11px] text-slate-500 mt-1">Keluhan: {{ $sale->complaint }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs">
                        <div class="font-bold text-white">Rp {{ number_format((float) $sale->total_amount, 0, ',', '.') }}</div>
                        @if($sale->next_service_estimate)
                            <div class="text-sky-300 mt-0.5">Estimasi berikutnya: {{ $sale->next_service_estimate->format('d M Y') }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.sales.show', $sale) }}" class="text-xs text-brand-blue hover:underline">Buka Nota</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat layanan untuk plat nomor ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
