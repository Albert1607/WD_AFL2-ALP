@extends('layouts.admin')

@section('title', 'Catat Penjualan Walk-in (POS) – Admin KPM')

@section('content')
<div class="max-w-4xl glass-card p-6 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-white font-heading">Catat Penjualan Walk-in / POS</h1>
            <p class="text-xs text-slate-400">Stok barang bertipe GOODS otomatis terpotong atomik ketika status IN_PROGRESS atau COMPLETED.</p>
        </div>
        <a href="{{ route('admin.sales.index') }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <form method="POST" action="{{ route('admin.sales.store') }}" class="space-y-5">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Pelanggan (Mitra / Walk-in)</label>
                <select id="pos-customer" name="customer_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    <option value="">-- Pilih Pelanggan --</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->user_id }}" {{ old('customer_id') == $c->user_id ? 'selected' : '' }}>
                            {{ $c->name }} ({{ $c->phone_number ?? $c->username }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Kendaraan (Opsional jika beli sparepart saja)</label>
                <select id="pos-vehicle" name="vehicle_id" class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    <option value="">-- Tanpa Kendaraan (Sparepart Only) --</option>
                    @foreach($customers as $c)
                        @foreach($c->vehicles as $v)
                            <option value="{{ $v->vehicle_id }}" data-owner="{{ $c->user_id }}" {{ old('vehicle_id') == $v->vehicle_id ? 'selected' : '' }}>
                                {{ $v->displayLabel() }} ({{ $c->name }})
                            </option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Status Awal Transaksi</label>
                <select name="status" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" {{ old('status', 'IN_PROGRESS') === $st->value ? 'selected' : '' }}>
                            {{ $st->label() }} ({{ $st->value }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Odometer / KM Kendaraan (Opsional)</label>
                <input type="number" min="0" name="service_mileage" value="{{ old('service_mileage') }}" placeholder="Contoh: 45000" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
        </div>

        {{-- Dynamic POS Items --}}
        <div class="space-y-3 border border-white/10 p-4 bg-white/[0.02]">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-white">Daftar Item Jasa / Sparepart</h2>
                <button type="button" id="add-pos-item" class="text-xs font-semibold text-brand-blue hover:underline cursor-pointer">+ Tambah Baris</button>
            </div>

            <div id="pos-items-container" class="space-y-2.5">
                <div class="grid grid-cols-12 gap-2 pos-item-row">
                    <div class="col-span-6">
                        <select name="items[0][product_id]" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-xs text-white">
                            <option value="">-- Pilih Produk / Jasa --</option>
                            @foreach($products as $p)
                                <option value="{{ $p->product_id }}">
                                    [{{ $p->category?->type->value }}] {{ $p->name }} ({{ $p->priceFormatted() }}@if($p->isGoods()) · Stok: {{ $p->stock_quantity }}@endif)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <input type="number" name="items[0][quantity]" value="1" min="1" required placeholder="Qty" class="w-full bg-white/5 border border-white/15 px-2.5 py-2 text-xs text-white">
                    </div>
                    <div class="col-span-4">
                        <input type="number" name="items[0][unit_price]" step="500" min="0" placeholder="Harga custom (kosong = default)" class="w-full bg-white/5 border border-white/15 px-2.5 py-2 text-xs text-white">
                    </div>
                </div>
            </div>
        </div>

        {{-- Initial Payment (required when status != BOOKING) --}}
        <div class="space-y-3 border border-brand-blue/30 p-4 bg-brand-blue/5">
            <h2 class="text-xs font-bold uppercase tracking-wider text-sky-300">Pembayaran Awal (Wajib untuk QUEUED / IN_PROGRESS / COMPLETED)</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] text-slate-300 mb-1">Tipe</label>
                    <select name="payment_type" class="w-full bg-[#11151c] border border-white/15 px-2.5 py-2 text-xs text-white">
                        <option value="">-- Belum Bayar --</option>
                        @foreach($paymentTypes as $pt)
                            <option value="{{ $pt->value }}" {{ old('payment_type', 'SETTLEMENT') === $pt->value ? 'selected' : '' }}>{{ $pt->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] text-slate-300 mb-1">Metode</label>
                    <select name="payment_method" class="w-full bg-[#11151c] border border-white/15 px-2.5 py-2 text-xs text-white">
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm->value }}" {{ old('payment_method', 'CASH') === $pm->value ? 'selected' : '' }}>{{ $pm->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] text-slate-300 mb-1">Nominal (Rp)</label>
                    <input type="number" step="1000" min="1" name="payment_amount" value="{{ old('payment_amount') }}" placeholder="Total / Deposit" class="w-full bg-white/5 border border-white/15 px-2.5 py-2 text-xs text-white">
                </div>
                <div>
                    <label class="block text-[11px] text-slate-300 mb-1">Catatan</label>
                    <input type="text" name="payment_notes" value="{{ old('payment_notes') }}" placeholder="Tunai di kasir / BCA" class="w-full bg-white/5 border border-white/15 px-2.5 py-2 text-xs text-white">
                </div>
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Keluhan / Catatan Pengerjaan</label>
            <textarea name="complaint" rows="2" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">{{ old('complaint') }}</textarea>
        </div>

        <button type="submit" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-3 cursor-pointer">
            Simpan Transaksi POS
        </button>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const addBtn = document.getElementById('add-pos-item');
    const container = document.getElementById('pos-items-container');
    let idx = 1;

    addBtn?.addEventListener('click', () => {
        const firstRow = container.querySelector('.pos-item-row');
        const clone = firstRow.cloneNode(true);
        clone.querySelector('select').name = `items[${idx}][product_id]`;
        clone.querySelector('select').selectedIndex = 0;
        const inputs = clone.querySelectorAll('input');
        inputs[0].name = `items[${idx}][quantity]`;
        inputs[0].value = 1;
        inputs[1].name = `items[${idx}][unit_price]`;
        inputs[1].value = '';
        container.appendChild(clone);
        idx++;
    });

    const customerSelect = document.getElementById('pos-customer');
    const vehicleSelect = document.getElementById('pos-vehicle');
    const filterVehicles = () => {
        const ownerId = customerSelect.value;
        Array.from(vehicleSelect.options).forEach((opt) => {
            if (!opt.value) return;
            const matches = !ownerId || opt.dataset.owner === ownerId;
            opt.hidden = !matches;
            if (!matches && opt.selected) {
                vehicleSelect.value = '';
            }
        });
    };
    customerSelect?.addEventListener('change', filterVehicles);
    filterVehicles();
});
</script>
@endpush
@endsection
