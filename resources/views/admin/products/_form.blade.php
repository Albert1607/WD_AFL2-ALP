@php
    $isEdit = isset($product);
    $selectedCategoryId = old('product_category_id', $product->product_category_id ?? $categories->first()?->product_category_id);
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label class="block text-xs font-medium text-slate-300 mb-1.5">Kategori (Menentukan SERVICE vs GOODS)</label>
        <select id="product_category_id" name="product_category_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2.5 text-sm text-white">
            @foreach($categories as $category)
                <option value="{{ $category->product_category_id }}"
                        data-type="{{ $category->type->value }}"
                        {{ (int) $selectedCategoryId === $category->product_category_id ? 'selected' : '' }}>
                    [{{ $category->type->value }}] {{ $category->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block text-xs font-medium text-slate-300 mb-1.5">Merk (Opsional untuk Jasa)</label>
        <select name="brand_id" class="w-full bg-[#11151c] border border-white/15 px-3 py-2.5 text-sm text-white">
            <option value="">-- Tanpa Merk / Umum --</option>
            @foreach($brands as $brand)
                <option value="{{ $brand->brand_id }}" {{ (string) old('brand_id', $product->brand_id ?? '') === (string) $brand->brand_id ? 'selected' : '' }}>
                    {{ $brand->name }} ({{ $brand->type->label() }})
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Produk / Layanan</label>
        <input type="text" name="name" value="{{ old('name', $product->name ?? '') }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white">
    </div>

    <div>
        <label class="block text-xs font-medium text-slate-300 mb-1.5">Slug URL (Kosongkan untuk otomatis)</label>
        <input type="text" name="slug" value="{{ old('slug', $product->slug ?? '') }}" class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white">
    </div>
</div>

<div>
    <label class="block text-xs font-medium text-slate-300 mb-1.5">Deskripsi</label>
    <textarea name="description" rows="4" required class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white">{{ old('description', $product->description ?? '') }}</textarea>
</div>

{{-- SERVICE fields --}}
<div id="service-fields" class="p-4 border border-brand-blue/30 bg-brand-blue/5 grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
        <label class="block text-xs font-medium text-slate-300 mb-1.5">Harga Mulai Jasa (Rp)</label>
        <input type="number" step="1000" min="0" name="service_starting_price" value="{{ old('service_starting_price', $product->service_starting_price ?? '') }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-300 mb-1.5">Estimasi Durasi</label>
        <input type="text" name="service_estimated_duration" value="{{ old('service_estimated_duration', $product->service_estimated_duration ?? '') }}" placeholder="Contoh: 45–60 menit" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-300 mb-1.5">Interval Servis Berkala (Hari)</label>
        <input type="number" min="1" name="service_interval_days" value="{{ old('service_interval_days', $product->service_interval_days ?? '') }}" placeholder="Contoh: 90" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
    </div>
</div>

{{-- GOODS fields --}}
<div id="goods-fields" class="p-4 border border-emerald-500/30 bg-emerald-500/5 grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
        <label class="block text-xs font-medium text-slate-300 mb-1.5">Harga Jual Satuan (Rp)</label>
        <input type="number" step="500" min="0" name="selling_price" value="{{ old('selling_price', $product->selling_price ?? '') }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-300 mb-1.5">Stok Saat Ini</label>
        <input type="number" min="0" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity ?? 0) }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-300 mb-1.5">Batas Minimum Stok (Alert Restock)</label>
        <input type="number" min="0" name="min_stock" value="{{ old('min_stock', $product->min_stock ?? 5) }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
    </div>
</div>

<div>
    <label class="block text-xs font-medium text-slate-300 mb-1.5">Foto Produk / Layanan (Opsional, maks 2 MB)</label>
    @if($isEdit && $product->image)
        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="h-24 mb-2 object-cover border border-white/10">
    @endif
    <input type="file" name="image" accept="image/*" class="w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3 file:border-0 file:bg-brand-blue file:text-white">
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const select = document.getElementById('product_category_id');
    const serviceBox = document.getElementById('service-fields');
    const goodsBox = document.getElementById('goods-fields');

    const syncVisibility = () => {
        const type = select.options[select.selectedIndex]?.dataset?.type;
        serviceBox.classList.toggle('hidden', type === 'GOODS');
        goodsBox.classList.toggle('hidden', type !== 'GOODS');
    };

    select.addEventListener('change', syncVisibility);
    syncVisibility();
});
</script>
@endpush
