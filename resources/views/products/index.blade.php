@extends('layouts.app')

@section('title', 'Layanan & Produk – ' . config('bengkel.name'))
@section('meta_description', 'Lihat semua layanan servis mobil serta sparepart & oli ready stock di ' . config('bengkel.name') . '.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 space-y-10">

    @if(session('success'))
        <div class="border border-emerald-500/40 bg-emerald-500/10 px-5 py-4 text-sm text-emerald-300" role="status">
            {{ session('success') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="fade-up flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <x-section-title
            label="Katalog Terpadu"
            title='Layanan Servis &amp; <span class="text-brand-blue">Sparepart</span> Ready Stock'
            subtitle="Filter berdasarkan jenis jasa atau barang fisik, kategori, maupun kata kunci untuk melihat estimasi harga dan ketersediaan stok."
            align="left"
        />

        @if(auth()->user()?->isAdmin())
            <a href="{{ route('admin.products.create') }}"
               class="shrink-0 inline-flex items-center gap-2 bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-5 py-3 transition-colors shadow-lg shadow-blue-900/40">
                + Tambah Produk / Jasa
            </a>
        @endif
    </div>

    {{-- Type switcher + Search --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 fade-up">
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter tipe katalog">
            @php
                $types = [
                    null => 'Semua',
                    'SERVICE' => 'Jasa Servis',
                    'GOODS' => 'Sparepart & Oli',
                ];
            @endphp
            @foreach($types as $typeValue => $typeLabel)
                <a href="{{ route('products.index', array_filter(['type' => $typeValue, 'search' => $search !== '' ? $search : null])) }}"
                   class="px-4 py-2 text-sm font-semibold transition-colors
                          {{ ($activeType?->value ?? null) === $typeValue
                               ? 'bg-brand-blue text-white'
                               : 'glass-card text-slate-300 hover:text-white hover:bg-white/12' }}">
                    {{ $typeLabel }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('products.index') }}" role="search" class="flex-1 max-w-xl">
            @if($activeType)
                <input type="hidden" name="type" value="{{ $activeType->value }}">
            @endif
            @if($activeCategory)
                <input type="hidden" name="kategori" value="{{ $activeCategory->slug }}">
            @endif
            <div class="flex gap-2">
                <div class="relative flex-1">
                    <label for="search-produk" class="sr-only">Cari layanan atau sparepart</label>
                    <input
                        id="search-produk"
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari jasa atau sparepart (oli, rem, filter, tune up)..."
                        class="w-full bg-white/5 border border-white/15 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none"
                    >
                </div>
                <button type="submit" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-5 py-2.5 cursor-pointer">
                    Cari
                </button>
                @if($search !== '' || $activeCategory || $activeType)
                    <a href="{{ route('products.index') }}" class="glass-card px-4 py-2.5 text-sm text-slate-300 hover:text-white">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Category filter pills --}}
    <nav class="flex flex-wrap gap-2 fade-up" aria-label="Filter kategori">
        <a href="{{ route('products.index', array_filter(['type' => $activeType?->value, 'search' => $search !== '' ? $search : null])) }}"
           class="px-3.5 py-2 text-xs font-medium transition-colors
                  {{ ! $activeCategory ? 'bg-white/15 text-white border border-brand-blue/60' : 'glass-card text-slate-400 hover:text-white' }}">
            Semua Kategori
        </a>
        @foreach($categories as $category)
            <a href="{{ route('products.index', array_filter(['type' => $activeType?->value, 'kategori' => $category->slug, 'search' => $search !== '' ? $search : null])) }}"
               class="px-3.5 py-2 text-xs font-medium transition-colors
                      {{ $activeCategory?->product_category_id === $category->product_category_id
                           ? 'bg-brand-blue text-white'
                           : 'glass-card text-slate-400 hover:text-white' }}">
                {{ $category->name }}
                <span class="ml-1 opacity-60">({{ $category->products_count }})</span>
            </a>
        @endforeach
    </nav>

    @if($activeCategory)
        <div class="glass-card p-5 flex items-start gap-4 fade-up">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="font-semibold text-white font-heading">{{ $activeCategory->name }}</h2>
                    <span class="text-[10px] font-semibold uppercase px-2 py-0.5 bg-brand-blue/20 text-brand-blue border border-brand-blue/30">
                        {{ $activeCategory->type->label() }}
                    </span>
                </div>
                <p class="text-sm text-slate-400 mt-1">{{ $activeCategory->description }}</p>
            </div>
        </div>
    @endif

    @if($search !== '')
        <p class="text-sm text-slate-400" role="status">
            Menampilkan <span class="font-semibold text-white">{{ $products->total() }}</span> hasil pencarian untuk
            <span class="font-semibold text-white">"{{ $search }}"</span>.
        </p>
    @endif

    {{-- Grid --}}
    @if($products->isEmpty())
        <div class="glass-card p-12 text-center space-y-4">
            <p class="text-slate-400">
                @if($search !== '')
                    Tidak ada layanan atau produk yang cocok dengan "{{ $search }}".
                @else
                    Belum ada item dalam kategori ini.
                @endif
            </p>
            <a href="{{ route('products.index') }}" class="inline-flex text-sm font-semibold text-brand-blue hover:underline">
                Tampilkan semua layanan &amp; produk
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($products as $product)
                <div class="fade-up" style="transition-delay: {{ $loop->index * 60 }}ms">
                    <x-service-card :product="$product" />
                </div>
            @endforeach
        </div>

        @if($products->hasPages())
            <div class="pt-2">
                {{ $products->links('vendor.pagination.dark') }}
            </div>
        @endif
    @endif
</div>
@endsection
