@extends(auth()->user()->portalLayout())

@section('title', 'Detail Order ' . $sale->orderCode() . ' – ' . config('bengkel.name'))

@section('content')
@php
    $verifiedPaid = $sale->verifiedPaidAmount();
    $remaining = $sale->remainingAmount();
    $activePayments = $sale->payments->where('status', '!=', \App\Enums\PaymentStatus::Rejected);
    $hasActiveDeposit = $activePayments->contains(fn ($p) => $p->type === \App\Enums\PaymentType::Deposit);
    $hasActiveSettlement = $activePayments->contains(fn ($p) => $p->type === \App\Enums\PaymentType::Settlement);
    $canUploadPayment = $sale->status !== \App\Enums\SaleStatus::Cancelled && $activePayments->count() < 2 && $remaining > 0 && ! $hasActiveSettlement;
@endphp

<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <span class="text-xs uppercase tracking-widest text-brand-blue font-semibold">Detail Transaksi &amp; Pembayaran</span>
        <h1 class="text-2xl font-bold text-white font-heading">{{ $sale->orderCode() }} — {{ $sale->vehicle?->displayLabel() ?? 'Pembelian Sparepart' }}</h1>
        <p class="text-xs text-slate-400 mt-1">
            Tanggal Booking: {{ $sale->booking_date?->format('d M Y') ?? $sale->created_at->format('d M Y') }}
            @if($sale->service_mileage) · Odometer: {{ number_format($sale->service_mileage, 0, ',', '.') }} km @endif
            @if($sale->next_service_estimate) · Prediksi Servis Berikutnya: {{ $sale->next_service_estimate->format('d M Y') }} @endif
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <span class="px-3 py-2 text-xs font-bold uppercase border {{ $sale->status->badgeClass() }}">{{ $sale->status->label() }}</span>
        @if($sale->canReceiveTestimonial())
            <a href="{{ route('portal.testimonials.create', $sale) }}" class="bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold px-4 py-2">
                ★ Beri Testimoni
            </a>
        @endif
        <a href="{{ route('portal.orders.index') }}" class="glass-card px-4 py-2 text-xs font-semibold text-white hover:bg-white/10">← Kembali</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Left: Invoice Items & Payment History --}}
    <div class="lg:col-span-7 space-y-6">
        <div class="glass-card p-6 space-y-4">
            <h2 class="text-base font-bold text-white font-heading">Rincian Jasa &amp; Sparepart</h2>
            @if($sale->complaint)
                <div class="bg-white/5 border border-white/10 p-3 text-xs text-slate-300">
                    <span class="text-slate-500">Keluhan:</span> {{ $sale->complaint }}
                </div>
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
                            <td class="py-2.5 text-white">{{ $item->product?->name ?? 'Item' }}</td>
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
                        <td colspan="3" class="pt-1 text-xs text-slate-400">Sudah Terverifikasi</td>
                        <td class="pt-1 text-right text-xs font-semibold text-emerald-400">Rp {{ number_format($verifiedPaid, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="3" class="pt-1 text-xs text-slate-300">Sisa Tagihan</td>
                        <td class="pt-1 text-right text-sm font-bold text-brand-blue">Rp {{ number_format($remaining, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="glass-card p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-white font-heading">Riwayat Pembayaran (Maks. 2 Tahap)</h2>
                <a href="{{ $waConfirmUrl }}" target="_blank" rel="noopener noreferrer" class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-3 py-1.5">
                    Konfirmasi WA
                </a>
            </div>
            <div class="space-y-3">
                @forelse($sale->payments as $payment)
                    <div class="bg-white/5 border border-white/10 p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-white">{{ $payment->type->label() }}</span>
                                <span class="text-xs text-slate-400">({{ $payment->method->label() }})</span>
                                <span class="px-2 py-0.5 text-[10px] font-bold uppercase border {{ $payment->status->badgeClass() }}">
                                    {{ $payment->status->value }}
                                </span>
                            </div>
                            <div class="text-sm font-bold text-brand-blue">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</div>
                            @if($payment->notes)
                                <div class="text-xs text-slate-400">Catatan: {{ $payment->notes }}</div>
                            @endif
                            <div class="text-[11px] text-slate-500">{{ $payment->created_at?->format('d M Y H:i') }}</div>
                        </div>
                        @if($payment->payment_proof)
                            <a href="{{ route('payments.proof', $payment) }}" target="_blank" class="text-xs text-sky-300 hover:underline border border-white/15 px-3 py-1.5">
                                Lihat Bukti Transfer
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-500">Belum ada pembayaran diunggah. Silakan transfer ke rekening BCA di samping lalu unggah bukti transfer.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Right: BCA Bank Details & Proof Upload Form (W-08) --}}
    <div class="lg:col-span-5 space-y-6">
        <div class="glass-card p-6 space-y-3 border-l-2 border-l-brand-blue">
            <span class="text-xs uppercase tracking-widest text-brand-blue font-semibold">Rekening Transfer Resmi</span>
            <div class="text-lg font-extrabold text-white font-heading">
                {{ config('bengkel.bca.bank_name') }} — {{ config('bengkel.bca.account_number') }}
            </div>
            <div class="text-xs text-slate-300">a.n. {{ config('bengkel.bca.account_name') }}</div>
            <p class="text-xs text-slate-400 leading-relaxed">
                Pengerjaan dimulai setelah pembayaran <strong>Deposit</strong> atau <strong>Pelunasan</strong> diverifikasi Admin. Pembayaran maksimal 2 kali (Deposit &amp; Pelunasan, tidak menerima cicilan).
            </p>
        </div>

        @if($canUploadPayment)
            <div class="glass-card p-6 space-y-4">
                <h2 class="text-base font-bold text-white font-heading">Upload Bukti Transfer BCA</h2>
                @if($errors->any())
                    <div class="border border-red-500/40 bg-red-500/10 p-3 text-xs text-red-300">
                        {{ $errors->first() }}
                    </div>
                @endif
                <form method="POST" action="{{ route('portal.orders.payments.store', $sale) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Tahap Pembayaran</label>
                        <select name="type" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                            @if(! $hasActiveDeposit)
                                <option value="DEPOSIT" {{ old('type') === 'DEPOSIT' ? 'selected' : '' }}>Deposit (Uang Muka)</option>
                            @endif
                            <option value="SETTLEMENT" {{ old('type', $hasActiveDeposit ? 'SETTLEMENT' : '') === 'SETTLEMENT' ? 'selected' : '' }}>
                                Pelunasan Penuh (Rp {{ number_format($remaining, 0, ',', '.') }})
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Nominal Transfer (Rp)</label>
                        <input type="number" step="1000" min="1" max="{{ (int) ceil($remaining) }}" name="amount"
                               value="{{ old('amount', $hasActiveDeposit ? (int) $remaining : '') }}"
                               required placeholder="Masukkan nominal transfer"
                               class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Foto / Screenshot Bukti Transfer BCA (maks 4 MB)</label>
                        <input type="file" name="payment_proof" required accept="image/*" class="w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3 file:border-0 file:bg-brand-blue file:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Catatan (Opsional)</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Transfer via m-BCA PT Logistik" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
                    </div>
                    <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                        Upload Bukti &amp; Lanjut Konfirmasi WA
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
