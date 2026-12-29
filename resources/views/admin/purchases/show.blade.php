@extends('layouts.admin')

@section('title', 'Detail PO ' . $purchase->poCode() . ' – Admin KPM')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <span class="text-xs uppercase tracking-widest text-brand-blue font-semibold">Purchase Order Supplier</span>
        <h1 class="text-2xl font-bold text-white font-heading">{{ $purchase->poCode() }} — {{ $purchase->supplier?->name }}</h1>
        <p class="text-xs text-slate-400">Dibuat oleh {{ $purchase->user?->name }} pada {{ $purchase->created_at->format('d M Y H:i') }}</p>
    </div>
    <div class="flex items-center gap-2">
        <span class="px-3 py-1.5 text-xs font-bold uppercase border {{ $purchase->delivery_status->badgeClass() }}">
            {{ $purchase->delivery_status->value }}
        </span>
        <a href="{{ route('admin.purchases.index') }}" class="glass-card px-4 py-2 text-xs text-white hover:bg-white/10">← Kembali</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-7 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Rincian Item PO</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                <tr>
                    <th class="py-2">Produk</th>
                    <th class="py-2 text-right">Harga Beli</th>
                    <th class="py-2 text-right">Qty</th>
                    <th class="py-2 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/8">
                @foreach($purchase->items as $item)
                    <tr>
                        <td class="py-2.5 text-white font-medium">{{ $item->supplierProduct?->product?->name }}</td>
                        <td class="py-2.5 text-right text-slate-300">Rp {{ number_format((float) $item->purchase_price, 0, ',', '.') }}</td>
                        <td class="py-2.5 text-right text-slate-300">{{ $item->quantity }}</td>
                        <td class="py-2.5 text-right font-semibold text-white">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="border-t border-white/15">
                <tr>
                    <td colspan="3" class="pt-3 font-semibold text-slate-300">Total PO</td>
                    <td class="pt-3 text-right font-extrabold text-white">Rp {{ number_format((float) $purchase->total_amount, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td colspan="3" class="pt-1 text-xs text-slate-400">Total Dibayar</td>
                    <td class="pt-1 text-right text-xs font-semibold text-emerald-400">Rp {{ number_format((float) $purchase->total_paid, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td colspan="3" class="pt-1 text-xs text-slate-300">Sisa Hutang PO</td>
                    <td class="pt-1 text-right text-sm font-bold text-brand-blue">Rp {{ number_format($purchase->remainingBalance(), 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="lg:col-span-5 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Update Pengiriman &amp; Pelunasan PO</h2>
        <p class="text-xs text-slate-400">Mengubah status menjadi <strong>RECEIVED</strong> akan secara atomik menambah stok semua item di atas dan mencatat audit <code>stock_logs</code>.</p>
        <form method="POST" action="{{ route('admin.purchases.update', $purchase) }}" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Status Pengiriman</label>
                <select name="delivery_status" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" {{ $purchase->delivery_status === $st ? 'selected' : '' }}>
                            {{ $st->label() }} ({{ $st->value }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Total Dibayar (Maks: Rp {{ number_format((float) $purchase->total_amount, 0, ',', '.') }})</label>
                <input type="number" step="1000" min="0" max="{{ (int) ceil((float) $purchase->total_amount) }}" name="total_paid" value="{{ old('total_paid', (int) $purchase->total_paid) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                Simpan Update PO
            </button>
        </form>
    </div>
</div>
@endsection
