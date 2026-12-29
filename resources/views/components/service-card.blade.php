{{-- x-service-card component (Unified SERVICE & GOODS) --}}
@props(['product'])

@php
    $imageUrl  = $product->imageUrl();
    $detailUrl = route('products.show', $product->slug);
    $isGoods   = $product->isGoods();
@endphp

<article class="glass-card service-card overflow-hidden flex flex-col h-full group">
    {{-- Image --}}
    <div class="relative h-48 overflow-hidden">
        <img src="{{ $imageUrl }}"
             alt="Foto {{ $product->name }}"
             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
             width="400" height="192"
             loading="lazy">
        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>

        {{-- Category + Type badge --}}
        <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2">
            @if($product->category)
                <span class="px-2.5 py-1 {{ $isGoods ? 'bg-emerald-600/90' : 'bg-brand-blue/90' }} text-white text-[10px] font-semibold uppercase tracking-wide backdrop-blur-sm">
                    {{ $isGoods ? 'BARANG' : 'JASA' }} · {{ $product->category->name }}
                </span>
            @endif
        </div>
    </div>

    {{-- Body --}}
    <div class="p-5 flex flex-col flex-1 gap-3">
        <h3 class="text-base font-bold text-white font-heading leading-snug">
            {{ $product->name }}
        </h3>
        <p class="text-sm text-slate-400 leading-relaxed line-clamp-2 flex-1">
            {{ $product->description }}
        </p>

        {{-- Meta --}}
        <div class="flex items-center justify-between gap-4 text-xs text-slate-400 pt-1">
            @if($isGoods)
                <span class="inline-flex items-center gap-1.5 {{ $product->stock_quantity > $product->min_stock ? 'text-emerald-400' : ($product->stock_quantity > 0 ? 'text-amber-300' : 'text-red-400') }}">
                    <span class="w-2 h-2 {{ $product->stock_quantity > 0 ? 'bg-current' : 'bg-red-500' }}"></span>
                    {{ $product->stock_quantity > 0 ? "Stok: {$product->stock_quantity} unit" : 'Stok Habis' }}
                </span>
                @if($product->brand)
                    <span class="text-slate-500">{{ $product->brand->name }}</span>
                @endif
            @else
                <span class="flex items-center gap-1.5 text-slate-400">
                    <svg class="w-3.5 h-3.5 text-brand-blue" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" stroke-width="2"/>
                        <path d="M12 6v6l4 2" stroke-linecap="round" stroke-width="2"/>
                    </svg>
                    {{ $product->service_estimated_duration ?? 'Sesuai pengecekan' }}
                </span>
                @if($product->service_interval_days)
                    <span class="text-slate-500">Tiap {{ $product->service_interval_days }} hari</span>
                @endif
            @endif
        </div>

        {{-- Price + CTA --}}
        <div class="flex items-center justify-between pt-2 border-t border-white/8 mt-auto">
            <div>
                <span class="text-[10px] text-slate-500 uppercase tracking-wide">{{ $isGoods ? 'Harga Satuan' : 'Mulai dari' }}</span>
                <div class="text-brand-blue font-bold text-sm font-heading">
                    {{ $product->priceFormatted() }}
                </div>
            </div>
            <a href="{{ $detailUrl }}"
               class="text-xs font-semibold text-white bg-white/10 hover:bg-brand-blue px-3 py-1.5 transition-colors duration-200">
                Detail →
            </a>
        </div>
    </div>
</article>
