@extends('layouts.app')

@section('title', $product->name . ' – ' . config('bengkel.name'))
@section('meta_description', \Illuminate\Support\Str::limit($product->description ?? $product->name, 155))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-14">
    <nav class="text-xs text-slate-400 flex items-center gap-2" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-white">Beranda</a>
        <span>/</span>
        <a href="{{ route('products.index') }}" class="hover:text-white">Layanan &amp; Produk</a>
        <span>/</span>
        <span class="text-white">{{ $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-5 glass-card overflow-hidden">
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-full h-80 object-cover">
        </div>

        <div class="lg:col-span-7 glass-card p-6 sm:p-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 text-xs font-semibold uppercase {{ $product->isGoods() ? 'bg-emerald-600/20 text-emerald-300 border border-emerald-500/40' : 'bg-brand-blue/20 text-brand-blue border border-brand-blue/40' }}">
                        {{ $product->isGoods() ? 'BARANG / SPAREPART' : 'JASA SERVIS' }}
                    </span>
                    @if($product->category)
                        <span class="px-2.5 py-1 text-xs font-medium bg-white/8 text-slate-300 border border-white/10">
                            {{ $product->category->name }}
                        </span>
                    @endif
                    @if($product->brand)
                        <span class="px-2.5 py-1 text-xs font-medium bg-white/8 text-slate-300 border border-white/10">
                            Merk: {{ $product->brand->name }}
                        </span>
                    @endif
                </div>

                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('admin.products.edit', $product) }}" class="text-xs font-semibold px-3 py-1.5 bg-white/10 hover:bg-brand-blue text-white transition-colors">
                        Edit Item
                    </a>
                @endif
            </div>

            <h1 class="text-2xl sm:text-3xl font-extrabold text-white font-heading">{{ $product->name }}</h1>

            <p class="text-slate-300 leading-relaxed text-sm sm:text-base">{{ $product->description }}</p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                <div class="bg-white/5 border border-white/10 p-4">
                    <div class="text-[11px] uppercase tracking-wider text-slate-400">
                        {{ $product->isGoods() ? 'Harga Satuan' : 'Harga Mulai Dari' }}
                    </div>
                    <div class="text-xl font-extrabold text-brand-blue font-heading mt-1">{{ $product->priceFormatted() }}</div>
                </div>

                @if($product->isService())
                    <div class="bg-white/5 border border-white/10 p-4">
                        <div class="text-[11px] uppercase tracking-wider text-slate-400">Estimasi Durasi</div>
                        <div class="text-sm font-semibold text-white mt-1.5">{{ $product->service_estimated_duration ?? 'Sesuai inspeksi' }}</div>
                    </div>
                    <div class="bg-white/5 border border-white/10 p-4">
                        <div class="text-[11px] uppercase tracking-wider text-slate-400">Interval Servis Berkala</div>
                        <div class="text-sm font-semibold text-white mt-1.5">
                            {{ $product->service_interval_days ? "Setiap {$product->service_interval_days} hari" : 'Sesuai kebutuhan' }}
                        </div>
                    </div>
                @else
                    <div class="bg-white/5 border border-white/10 p-4">
                        <div class="text-[11px] uppercase tracking-wider text-slate-400">Ketersediaan Stok</div>
                        <div class="text-sm font-semibold mt-1.5 {{ $product->stock_quantity > 0 ? 'text-emerald-400' : 'text-red-400' }}">
                            {{ $product->stock_quantity > 0 ? "Tersedia ({$product->stock_quantity} unit)" : 'Stok Habis' }}
                        </div>
                    </div>
                    <div class="bg-white/5 border border-white/10 p-4">
                        <div class="text-[11px] uppercase tracking-wider text-slate-400">Keaslian</div>
                        <div class="text-sm font-semibold text-white mt-1.5">100% Original Bergaransi</div>
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                @if(! auth()->user()?->isAdmin())
                    <a href="{{ route('portal.bookings.create', ['product_id' => $product->product_id]) }}"
                       class="inline-flex items-center gap-2 bg-brand-blue hover:bg-blue-700 text-white font-semibold px-6 py-3 text-sm transition-colors shadow-lg shadow-blue-900/40">
                        {{ $product->isGoods() ? 'Pesan / Booking Sekarang' : 'Booking Servis Sekarang' }} →
                    </a>
                @endif
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 glass-card hover:bg-white/12 text-white font-semibold px-6 py-3 text-sm transition-colors">
                    Konsultasi via WhatsApp
                </a>
            </div>
        </div>
    </div>

    @if($testimonials->isNotEmpty())
        <section class="space-y-6">
            <h2 class="text-xl font-bold text-white font-heading">Testimoni Pelanggan Terverifikasi</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($testimonials as $t)
                    <x-testimonial-card :testimoni="$t" />
                @endforeach
            </div>
        </section>
    @endif

    @if($relatedProducts->isNotEmpty())
        <section class="space-y-6">
            <h2 class="text-xl font-bold text-white font-heading">Item Serupa Lainnya</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($relatedProducts as $rel)
                    <x-service-card :product="$rel" />
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
