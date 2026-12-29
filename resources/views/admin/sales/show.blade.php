@extends('layouts.admin')

@section('title', 'Kelola Transaksi ' . $sale->orderCode() . ' – Admin KPM')

@section('content')
@php
    $verifiedPaid = $sale->verifiedPaidAmount();
    $remaining = $sale->remainingAmount();
    $isTerminal = in_array($sale->status, [\App\Enums\SaleStatus::Completed, \App\Enums\SaleStatus::Cancelled], true);
@endphp

<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <span class="text-xs uppercase tracking-widest text-brand-blue font-semibold">Nota Transaksi Bengkel</span>
        <h1 class="text-2xl font-bold text-white font-heading">{{ $sale->orderCode() }} — {{ $sale->customer?->name }}</h1>
        <p class="text-xs text-slate-400 mt-1">
            {{ $sale->vehicle ? $sale->vehicle->displayLabel() : 'Pembelian Sparepart Tanpa Servis' }}
            @if($sale->service_mileage) · KM: {{ number_format($sale->service_mileage, 0, ',', '.') }} @endif
            @if($sale->next_service_estimate) · Estimasi Servis Berikutnya: {{ $sale->next_service_estimate->format('d M Y') }} @endif
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <span class="px-3 py-2 text-xs font-bold uppercase border {{ $sale->status->badgeClass() }}">{{ $sale->status->value }}</span>
        <a href="{{ $waStatusUrl }}" target="_blank" rel="noopener noreferrer" class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2">
            Kirim Update WA
        </a>
        <a href="{{ route('admin.sales.index') }}" class="glass-card px-4 py-2 text-xs text-white hover:bg-white/10">← Kembali</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Left: Items + Payments --}}
    <div class="lg:col-span-7 space-y-6">
        <div class="glass-card p-6 space-y-4">
            <h2 class="text-base font-bold text-white font-heading">Rincian Item Nota</h2>
            @if($sale->complaint)
                <div class="bg-white/5 border border-white/10 p-3 text-xs text-slate-300">Keluhan: {{ $sale->complaint }}</div>
            @endif
            <table class="w-full text-left text-sm">
                <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="py-2">Item</th>
                        <th class="py-2 text-right">Harga</th>
                        <th class="py-2 text-right">Qty</th>
                        <th class="py-2 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/8">
                    @foreach($sale->items as $item)
                        <tr>
                            <td class="py-2.5 text-white">
                                {{ $item->product?->name ?? 'Item' }}
                                <span class="text-[10px] text-slate-500">({{ $item->product?->category?->type->value }})</span>
                            </td>
                            <td class="py-2.5 text-right text-slate-300">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                            <td class="py-2.5 text-right text-slate-300">{{ $item->quantity }}</td>
                            <td class="py-2.5 text-right font-semibold text-white">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-white/15">
                    <tr>
                        <td colspan="3" class="pt-3 font-semibold text-slate-300">Total Tagihan</td>
                        <td class="pt-3 text-right font-extrabold text-white">Rp {{ number_format((float) $sale->total_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="pt-1 text-xs text-slate-400">Terbayar (Verified)</td>
                        <td class="pt-1 text-right text-xs font-semibold text-emerald-400">Rp {{ number_format($verifiedPaid, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="pt-1 text-xs text-slate-300">Sisa Piutang / Pelunasan</td>
                        <td class="pt-1 text-right text-sm font-bold text-brand-blue">Rp {{ number_format($remaining, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>

            @if(! $isTerminal)
                <form method="POST" action="{{ route('admin.sales.items.store', $sale) }}" class="pt-4 border-t border-white/10 grid grid-cols-12 gap-2">
                    @csrf
                    <div class="col-span-6">
                        <select name="product_id" required class="w-full bg-[#11151c] border border-white/15 px-2.5 py-2 text-xs text-white">
                            <option value="">+ Tambah Jasa / Sparepart Tambahan...</option>
                            @foreach($products as $p)
                                <option value="{{ $p->product_id }}">[{{ $p->category?->type->value }}] {{ $p->name }} ({{ $p->priceFormatted() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <input type="number" name="quantity" value="1" min="1" required class="w-full bg-white/5 border border-white/15 px-2.5 py-2 text-xs text-white">
                    </div>
                    <div class="col-span-2">
                        <input type="number" name="unit_price" step="500" min="0" placeholder="Harga" class="w-full bg-white/5 border border-white/15 px-2.5 py-2 text-xs text-white">
                    </div>
                    <div class="col-span-2">
                        <button type="submit" class="w-full bg-white/10 hover:bg-brand-blue text-white text-xs font-semibold py-2 cursor-pointer">Tambah</button>
                    </div>
                </form>
            @endif
        </div>

        <div class="glass-card p-6 space-y-4">
            <h2 class="text-base font-bold text-white font-heading">Riwayat Pembayaran Transaksi</h2>
            @forelse($sale->payments as $payment)
                <div class="bg-white/5 border border-white/10 p-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-white">{{ $payment->type->label() }}</span>
                            <span class="text-xs text-slate-400">· {{ $payment->method->label() }}</span>
                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase border {{ $payment->status->badgeClass() }}">{{ $payment->status->value }}</span>
                        </div>
                        <div class="text-sm font-bold text-brand-blue mt-1">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</div>
                        @if($payment->notes) <div class="text-xs text-slate-400">{{ $payment->notes }}</div> @endif
                    </div>
                    <div class="flex items-center gap-2">
                        @if($payment->payment_proof)
                            <a href="{{ route('payments.proof', $payment) }}" target="_blank" class="text-xs text-sky-300 border border-white/15 px-3 py-1.5 hover:bg-white/10">Bukti</a>
                        @endif
                        @if($payment->status === \App\Enums\PaymentStatus::Pending)
                            <a href="{{ route('admin.payments.index', ['selected' => $payment->payment_id]) }}" class="text-xs bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5">Verifikasi</a>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada pembayaran tercatat.</p>
            @endforelse
        </div>
    </div>

    {{-- Right: Status Progression & Record Payment --}}
    <div class="lg:col-span-5 space-y-6">
        @if(! $isTerminal)
            <div class="glass-card p-6 space-y-4">
                <h2 class="text-base font-bold text-white font-heading">Update Status Pengerjaan &amp; Odometer</h2>
                <form method="POST" action="{{ route('admin.sales.status.update', $sale) }}" class="space-y-4">
                    @csrf @method('PATCH')
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Status Baru</label>
                        <select name="status" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                            @foreach($statuses as $st)
                                <option value="{{ $st->value }}" {{ $sale->status === $st ? 'selected' : '' }}>{{ $st->label() }} ({{ $st->value }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Angka Odometer / KM</label>
                        <input type="number" min="0" name="service_mileage" value="{{ old('service_mileage', $sale->service_mileage) }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
                    </div>
                    <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                        Simpan Perubahan Status
                    </button>
                </form>
            </div>
        @endif

        @if($sale->status !== \App\Enums\SaleStatus::Cancelled && $remaining > 0 && $sale->activePaymentsCount() < 2)
            <div class="glass-card p-6 space-y-4">
                <h2 class="text-base font-bold text-white font-heading">Catat Pembayaran Kasir (Langsung Verified)</h2>
                <form method="POST" action="{{ route('admin.sales.payments.store', $sale) }}" enctype="multipart/form-data" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Tipe</label>
                        <select name="type" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                            @foreach($paymentTypes as $pt)
                                <option value="{{ $pt->value }}" {{ $sale->hasVerifiedPayment() && $pt->value === 'SETTLEMENT' ? 'selected' : '' }}>{{ $pt->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Metode</label>
                        <select name="method" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm->value }}">{{ $pm->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Nominal (Sisa: Rp {{ number_format($remaining, 0, ',', '.') }})</label>
                        <input type="number" step="1000" min="1" name="amount" value="{{ (int) $remaining }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Catatan</label>
                        <input type="text" name="notes" placeholder="Tunai di kasir / Transfer BCA" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
                    </div>
                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                        Catat &amp; Verifikasi Pembayaran
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
