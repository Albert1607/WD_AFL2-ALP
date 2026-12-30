@extends('layouts.admin')

@section('title', 'Verifikasi Pembayaran BCA – Admin KPM')

@section('content')
<div>
    <h1 class="text-2xl font-bold text-white font-heading">Verifikasi Pembayaran &amp; Notifikasi WhatsApp</h1>
    <p class="text-sm text-slate-400">Periksa bukti transfer BCA (maks. 2x bayar: Deposit &amp; Pelunasan), verifikasi atomik, lalu kirim notifikasi WhatsApp otomatis.</p>
</div>

<div class="glass-card p-3 flex flex-wrap gap-2 text-xs">
    @foreach(['PENDING' => 'Menunggu Verifikasi', 'VERIFIED' => 'Terverifikasi', 'REJECTED' => 'Ditolak', 'ALL' => 'Semua'] as $val => $lbl)
        <a href="{{ route('admin.payments.index', ['status' => $val]) }}"
           class="px-3.5 py-2 font-semibold {{ strtoupper((string) $statusFilter) === $val ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300 hover:text-white' }}">
            {{ $lbl }}
        </a>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Queue table (SRS Mockup 4 left) --}}
    <div class="lg:col-span-7 glass-card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-4 py-3">Order / Mitra</th>
                    <th class="px-4 py-3">Tipe &amp; Metode</th>
                    <th class="px-4 py-3">Nominal</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/8">
                @forelse($payments as $p)
                    <tr class="{{ $selectedPayment?->payment_id === $p->payment_id ? 'bg-brand-blue/10' : '' }}">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.sales.show', $p->sale) }}" class="font-bold text-white hover:text-brand-blue">{{ $p->sale?->orderCode() }}</a>
                            <div class="text-xs text-slate-400">{{ $p->sale?->customer?->name }}</div>
                            @if($p->sale?->vehicle)
                                <div class="text-[11px] text-slate-500">{{ $p->sale->vehicle->license_plate }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <span class="font-bold text-sky-300">{{ $p->type->value }}</span>
                            <div class="text-slate-400">{{ $p->method->label() }}</div>
                        </td>
                        <td class="px-4 py-3 font-bold text-white whitespace-nowrap">
                            Rp {{ number_format((float) $p->amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase border {{ $p->status->badgeClass() }}">
                                {{ $p->status->value }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.payments.index', ['status' => $statusFilter, 'selected' => $p->payment_id]) }}"
                               class="text-xs font-semibold px-3 py-1.5 {{ $selectedPayment?->payment_id === $p->payment_id ? 'bg-brand-blue text-white' : 'bg-white/10 text-slate-200 hover:bg-white/20' }}">
                                Tinjau
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada data pembayaran untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($payments->hasPages())
            <div class="p-4 border-t border-white/8">{{ $payments->links('vendor.pagination.dark') }}</div>
        @endif
    </div>

    {{-- Right preview & atomic Verify/Reject panel (SRS Mockup 4 right) --}}
    <div class="lg:col-span-5 glass-card p-6 space-y-5">
        @if($selectedPayment)
            <div class="space-y-1">
                <span class="text-xs uppercase tracking-widest text-brand-blue font-semibold">Preview Bukti &amp; WA Pre-filled</span>
                <h2 class="text-lg font-bold text-white font-heading">
                    {{ $selectedPayment->sale?->orderCode() }} — Rp {{ number_format((float) $selectedPayment->amount, 0, ',', '.') }}
                </h2>
                <p class="text-xs text-slate-400">
                    {{ $selectedPayment->sale?->customer?->name }} · {{ $selectedPayment->type->label() }} ({{ $selectedPayment->method->label() }})
                </p>
            </div>

            @if($selectedPayment->payment_proof)
                <div class="border border-white/15 bg-black/40 p-2">
                    <img src="{{ route('payments.proof', $selectedPayment) }}"
                         alt="Bukti Transfer {{ $selectedPayment->sale?->orderCode() }}"
                         class="w-full max-h-72 object-contain mx-auto">
                </div>
            @else
                <div class="border border-white/10 bg-white/5 p-6 text-center text-xs text-slate-400">
                    Tidak ada lampiran gambar bukti transfer (pembayaran kasir / data seeder).
                </div>
            @endif

            @if($draftWaMessage)
                <div class="bg-white/5 border border-white/10 p-4 space-y-1.5">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-emerald-400">Pesan WhatsApp Otomatis:</div>
                    <p class="text-xs text-slate-300 leading-relaxed">"{{ $draftWaMessage }}"</p>
                </div>
            @endif

            @if($selectedPayment->status === \App\Enums\PaymentStatus::Pending)
                <form method="POST" action="{{ route('admin.payments.verify', $selectedPayment) }}" class="space-y-3">
                    @csrf
                    <input type="text" name="notes" placeholder="Catatan verifikasi mutasi BCA (opsional)" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-xs text-white">
                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                        ✓ Verify &amp; Siapkan Link WA
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.payments.reject', $selectedPayment) }}" class="pt-4 border-t border-white/10 space-y-3">
                    @csrf
                    <label class="block text-xs font-medium text-red-300">Tolak Bukti Transfer (Alasan wajib diisi)</label>
                    <input type="text" name="notes" required placeholder="Contoh: Nominal transfer tidak sesuai mutasi BCA" class="w-full bg-white/5 border border-red-500/40 px-3 py-2 text-xs text-white">
                    <button type="submit" class="w-full bg-red-600/80 hover:bg-red-700 text-white text-xs font-semibold py-2.5 cursor-pointer">
                        Reject &amp; Minta Upload Ulang via WA
                    </button>
                </form>
            @else
                <div class="border border-white/10 bg-white/5 p-4 text-xs text-slate-300 space-y-1">
                    <div>Status: <strong>{{ $selectedPayment->status->label() }}</strong></div>
                    <div>Diverifikasi oleh: {{ $selectedPayment->verifier?->name ?? '-' }}</div>
                    <div>Waktu: {{ $selectedPayment->verified_at?->format('d M Y H:i') ?? '-' }}</div>
                    @if($selectedPayment->notes) <div>Catatan: {{ $selectedPayment->notes }}</div> @endif
                </div>
            @endif
        @else
            <div class="py-12 text-center text-sm text-slate-500">Pilih pembayaran dari tabel di sebelah kiri untuk meninjau bukti transfer.</div>
        @endif
    </div>
</div>
@endsection
