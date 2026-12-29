@extends('layouts.admin')

@section('title', 'Buat PO Pembelian Baru – Admin KPM')

@section('content')
<div class="max-w-3xl glass-card p-6 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-white font-heading">Buat Purchase Order (PO) ke Supplier</h1>
            <p class="text-xs text-slate-400">Pilih supplier untuk melihat produk &amp; harga beli sesuai katalog (min_order divalidasi otomatis).</p>
        </div>
        <a href="{{ route('admin.purchases.index') }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <form method="GET" action="{{ route('admin.purchases.create') }}" class="flex items-end gap-3">
        <div class="flex-1">
            <label class="block text-xs font-medium text-slate-300 mb-1">Pilih Supplier</label>
            <select name="supplier_id" onchange="this.form.submit()" class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                @foreach($suppliers as $s)
                    <option value="{{ $s->supplier_id }}" {{ (int) $selectedSupplierId === $s->supplier_id ? 'selected' : '' }}>
                        {{ $s->name }} ({{ $s->supplierProducts->count() }} produk)
                    </option>
                @endforeach
            </select>
        </div>
    </form>

    @php
        $activeSupplier = $suppliers->firstWhere('supplier_id', $selectedSupplierId);
    @endphp

    @if(! $activeSupplier || $activeSupplier->supplierProducts->isEmpty())
        <div class="border border-amber-500/40 bg-amber-500/10 p-4 text-xs text-amber-200">
            Supplier terpilih belum memiliki katalog produk. Tambahkan produk pada halaman Master Supplier terlebih dahulu.
        </div>
    @else
        <form method="POST" action="{{ route('admin.purchases.store') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="supplier_id" value="{{ $activeSupplier->supplier_id }}">

            <div class="space-y-3 border border-white/10 p-4 bg-white/[0.02]">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-white">Item Pembelian ({{ $activeSupplier->name }})</h2>
                    <button type="button" id="add-po-item" class="text-xs font-semibold text-brand-blue hover:underline cursor-pointer">+ Tambah Baris</button>
                </div>
                <div id="po-items-container" class="space-y-2.5">
                    @php
                        $preSp = $preselectedProductId
                            ? $activeSupplier->supplierProducts->firstWhere('product_id', $preselectedProductId)
                            : $activeSupplier->supplierProducts->first();
                    @endphp
                    <div class="grid grid-cols-12 gap-2 po-item-row">
                        <div class="col-span-7">
                            <select name="items[0][supplier_product_id]" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-xs text-white">
                                @foreach($activeSupplier->supplierProducts as $sp)
                                    <option value="{{ $sp->supplier_product_id }}" {{ $preSp?->supplier_product_id === $sp->supplier_product_id ? 'selected' : '' }}>
                                        {{ $sp->product?->name }} — Rp {{ number_format((float) $sp->purchase_price, 0, ',', '.') }} (Min: {{ $sp->min_order }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-2">
                            <input type="number" name="items[0][quantity]" value="{{ $preSp?->min_order ?? 1 }}" min="1" required placeholder="Qty" class="w-full bg-white/5 border border-white/15 px-2.5 py-2 text-xs text-white">
                        </div>
                        <div class="col-span-3">
                            <input type="number" name="items[0][purchase_price]" step="500" min="0" placeholder="Harga (default)" class="w-full bg-white/5 border border-white/15 px-2.5 py-2 text-xs text-white">
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Nominal Sudah Dibayar Awal (Rp, ≤ Total PO)</label>
                <input type="number" step="1000" min="0" name="total_paid" value="{{ old('total_paid', 0) }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>

            <button type="submit" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-2.5 cursor-pointer">
                Simpan Purchase Order
            </button>
        </form>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const addBtn = document.getElementById('add-po-item');
    const container = document.getElementById('po-items-container');
    let idx = 1;
    addBtn?.addEventListener('click', () => {
        const firstRow = container.querySelector('.po-item-row');
        const clone = firstRow.cloneNode(true);
        clone.querySelector('select').name = `items[${idx}][supplier_product_id]`;
        const inputs = clone.querySelectorAll('input');
        inputs[0].name = `items[${idx}][quantity]`;
        inputs[1].name = `items[${idx}][purchase_price]`;
        inputs[1].value = '';
        container.appendChild(clone);
        idx++;
    });
});
</script>
@endpush
@endsection
