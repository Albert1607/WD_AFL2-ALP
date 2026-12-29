@extends('layouts.admin')

@section('title', 'Dashboard Operasional – Admin KPM')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white font-heading">Dashboard Operasional — {{ now()->translatedFormat('d F Y') }}</h1>
        <p class="text-sm text-slate-400">Ringkasan omzet harian, antrean bengkel, verifikasi BCA, dan prediksi kebutuhan stok mendatang.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.reports.sales.export', ['mode' => 'daily', 'date' => today()->toDateString()]) }}"
           class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2.5 transition-colors">
            ↓ Export Laporan Harian (.xlsx)
        </a>
        <a href="{{ route('admin.sales.create') }}"
           class="bg-brand-blue hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2.5 transition-colors">
            + Catat Penjualan Walk-in
        </a>
    </div>
</div>

{{-- KPI Cards (SRS Mockup 3) --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="glass-card p-5 border-t-2 border-t-emerald-500">
        <div class="text-xs text-slate-400 uppercase tracking-wider">Omzet Verified Hari Ini</div>
        <div class="text-2xl font-extrabold text-emerald-400 font-heading mt-2">
            Rp {{ number_format($todayRevenue, 0, ',', '.') }}
        </div>
        <div class="text-xs text-slate-500 mt-1">{{ $todayVerifiedCount }} Pembayaran Verified</div>
    </div>

    <div class="glass-card p-5 border-t-2 border-t-brand-blue">
        <div class="text-xs text-slate-400 uppercase tracking-wider">Kendaraan Dikerjakan</div>
        <div class="text-2xl font-extrabold text-white font-heading mt-2">{{ $activeVehiclesCount }} Mobil</div>
        <div class="text-xs text-slate-500 mt-1">{{ $queuedCount }} Antri · {{ $inProgressCount }} In Progress</div>
    </div>

    <a href="{{ route('admin.payments.index') }}" class="glass-card p-5 border-t-2 border-t-amber-500 hover:bg-white/8 transition-colors block">
        <div class="text-xs text-slate-400 uppercase tracking-wider">Menunggu Verifikasi BCA</div>
        <div class="text-2xl font-extrabold text-amber-300 font-heading mt-2">{{ $pendingPaymentsCount }} Pembayaran</div>
        <div class="text-xs text-slate-500 mt-1">Perlu Cek Mutasi →</div>
    </a>

    <div class="glass-card p-5 border-t-2 border-t-red-500">
        <div class="text-xs text-slate-400 uppercase tracking-wider">Alert Prediksi Stok</div>
        <div class="text-2xl font-extrabold text-red-400 font-heading mt-2">{{ $criticalStockItems->count() }} Item Kritis</div>
        <div class="text-xs text-slate-500 mt-1">Di bawah min_stock / ≤ 14 hari habis</div>
    </div>
</div>

{{-- W-14: Burn-Rate 30 Hari & Rekomendasi Supplier Termurah --}}
<div class="glass-card p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-amber-400">Prediksi Kebutuhan Masa Datang (Burn-Rate 30 Hari)</span>
            <h2 class="text-lg font-bold text-white font-heading">Rekomendasi Restock Sparepart &amp; Supplier Termurah</h2>
        </div>
        <a href="{{ route('admin.stock-logs.index') }}" class="glass-card px-3.5 py-2 text-xs text-slate-300 hover:text-white">
            Lihat Semua Stock Logs →
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Nama Produk</th>
                    <th class="px-4 py-3">Stok / Min</th>
                    <th class="px-4 py-3">Pemakaian/Hari</th>
                    <th class="px-4 py-3">Prediksi Habis</th>
                    <th class="px-4 py-3">Supplier Termurah</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/8">
                @forelse($stockPredictions->take(8) as $row)
                    @php
                        $product = $row['product'];
                        $cheapest = $row['cheapest_supplier_product'];
                    @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-white">{{ $product->name }}</div>
                            <div class="text-xs text-slate-500">{{ $product->category?->name }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs font-semibold {{ $product->stock_quantity <= $product->min_stock ? 'text-red-400' : 'text-slate-300' }}">
                            {{ $product->stock_quantity }} / {{ $product->min_stock }}
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-300">
                            {{ number_format($row['daily_burn_rate'], 2) }} /hari
                            <span class="text-slate-500">({{ $row['sold_30d'] }} / 30h)</span>
                        </td>
                        <td class="px-4 py-3">
                            @if($row['estimated_days_left'] !== null)
                                <span class="px-2 py-0.5 text-xs font-bold border {{ $row['estimated_days_left'] <= 7 ? 'border-red-500/50 bg-red-500/15 text-red-300' : ($row['estimated_days_left'] <= 14 ? 'border-amber-500/50 bg-amber-500/15 text-amber-300' : 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300') }}">
                                    ± {{ $row['estimated_days_left'] }} Hari Lagi
                                </span>
                            @elseif($product->stock_quantity <= $product->min_stock)
                                <span class="px-2 py-0.5 text-xs font-bold border border-red-500/50 bg-red-500/15 text-red-300">
                                    Di Bawah Min. Stok
                                </span>
                            @else
                                <span class="text-xs text-slate-500">Aman</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs">
                            @if($cheapest)
                                <div class="text-white font-medium">{{ $cheapest->supplier?->name }}</div>
                                <div class="text-emerald-400">Rp {{ number_format((float) $cheapest->purchase_price, 0, ',', '.') }} (min {{ $cheapest->min_order }})</div>
                            @else
                                <span class="text-slate-500">Belum ada supplier</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if($cheapest)
                                <a href="{{ route('admin.purchases.create', ['supplier_id' => $cheapest->supplier_id, 'product_id' => $product->product_id]) }}"
                                   class="inline-block bg-brand-blue hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5">
                                    Buat PO
                                </a>
                            @else
                                <a href="{{ route('admin.suppliers.index') }}" class="text-xs text-slate-400 hover:text-white">Atur Supplier</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada produk barang (GOODS).</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Bottom 2-column grid: W-11 Periodic Service Reminders & Recent Sales --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-6 glass-card p-6 space-y-4">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-emerald-400">Prediksi Servis Berkala (W-11)</span>
            <h2 class="text-lg font-bold text-white font-heading">Pengingat Jadwal Servis Pelanggan</h2>
        </div>

        <div class="space-y-3">
            @forelse($upcomingReminders as $reminder)
                @php $remSale = $reminder['sale']; @endphp
                <div class="bg-white/5 border border-white/10 p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="font-semibold text-white text-sm">
                            {{ $remSale->vehicle?->license_plate }} · {{ $remSale->customer?->name }}
                        </div>
                        <div class="text-xs text-slate-400">
                            {{ $remSale->vehicle?->vehicleModel?->fullName() }} · Estimasi: {{ $remSale->next_service_estimate->format('d M Y') }}
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase border {{ $reminder['is_overdue'] ? 'border-red-500/50 bg-red-500/15 text-red-300' : 'border-sky-500/40 bg-sky-500/15 text-sky-300' }}">
                            {{ $reminder['is_overdue'] ? 'Lewat ' . abs($reminder['days_remaining']) . 'h' : $reminder['days_remaining'] . 'h lagi' }}
                        </span>
                        <a href="{{ $reminder['wa_url'] }}" target="_blank" rel="noopener noreferrer"
                           class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-3 py-1.5">
                            WA Reminder
                        </a>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-500 py-4">Belum ada jadwal prediksi servis berkala.</p>
            @endforelse
        </div>
    </div>

    <div class="lg:col-span-6 glass-card p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-widest text-brand-blue">Aktivitas Terbaru</span>
                <h2 class="text-lg font-bold text-white font-heading">Transaksi &amp; Booking Terakhir</h2>
            </div>
            <a href="{{ route('admin.sales.index') }}" class="text-xs text-brand-blue hover:underline">Semua →</a>
        </div>

        <div class="space-y-2.5">
            @forelse($recentSales as $sale)
                <a href="{{ route('admin.sales.show', $sale) }}" class="block bg-white/5 hover:bg-white/10 border border-white/10 p-3.5 transition-colors">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-semibold text-white text-sm">{{ $sale->orderCode() }} — {{ $sale->customer?->name }}</div>
                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase border {{ $sale->status->badgeClass() }}">{{ $sale->status->value }}</span>
                    </div>
                    <div class="flex items-center justify-between text-xs text-slate-400 mt-1">
                        <span>{{ $sale->vehicle?->displayLabel() ?? 'Sparepart Only' }}</span>
                        <span class="font-bold text-white">Rp {{ number_format((float) $sale->total_amount, 0, ',', '.') }}</span>
                    </div>
                </a>
            @empty
                <p class="text-xs text-slate-500 py-4">Belum ada transaksi.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
