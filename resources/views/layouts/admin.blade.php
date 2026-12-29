<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title', 'Admin Panel – ' . config('bengkel.name'))</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/global/logo-kardiputramotor.jpeg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-full bg-[#0B0D10] text-slate-200 antialiased selection:bg-brand-blue selection:text-white">
    <div class="fixed inset-0 pointer-events-none overflow-hidden" aria-hidden="true">
        <div class="glow-red -top-32 -right-32"></div>
        <div class="glow-blue bottom-0 -left-48"></div>
    </div>

    <div class="min-h-screen flex flex-col lg:flex-row relative z-10">
        {{-- Sidebar --}}
        <aside class="w-full lg:w-64 shrink-0 glass-nav lg:border-b-0 lg:border-r border-white/10 flex flex-col">
            <div class="h-16 px-5 flex items-center justify-between border-b border-white/8">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                    <span class="px-2.5 py-1 bg-brand-blue text-white text-xs font-extrabold font-heading tracking-wider">{{ config('bengkel.short') }}</span>
                    <div class="leading-tight">
                        <span class="block text-sm font-bold text-white font-heading">Admin Panel</span>
                        <span class="block text-[10px] text-slate-400">Management System</span>
                    </div>
                </a>
                <button type="button"
                        onclick="document.getElementById('admin-sidebar-nav').classList.toggle('hidden')"
                        class="lg:hidden p-2 text-slate-400 hover:text-white border border-white/10"
                        aria-label="Toggle menu admin">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>

            @php
                $navGroups = [
                    'Operasional' => [
                        ['route' => 'admin.dashboard',       'pattern' => 'admin.dashboard',       'label' => 'Dashboard & Analitik'],
                        ['route' => 'admin.sales.index',     'pattern' => 'admin.sales.*',         'label' => 'POS Penjualan & Booking'],
                        ['route' => 'admin.payments.index',  'pattern' => 'admin.payments.*',      'label' => 'Verifikasi Pembayaran', 'badge' => $pendingPaymentsCount ?? 0],
                        ['route' => 'admin.reports.sales',   'pattern' => 'admin.reports.*',       'label' => 'Laporan Penjualan (.xlsx)'],
                    ],
                    'Master Katalog' => [
                        ['route' => 'admin.products.index',       'pattern' => 'admin.products.*',       'label' => 'Produk & Jasa'],
                        ['route' => 'admin.categories.index',     'pattern' => 'admin.categories.*',     'label' => 'Kategori Produk'],
                        ['route' => 'admin.brands.index',         'pattern' => 'admin.brands.*',         'label' => 'Merk (Brands)'],
                        ['route' => 'admin.vehicle-models.index', 'pattern' => 'admin.vehicle-models.*', 'label' => 'Model Kendaraan'],
                    ],
                    'Pelanggan & Armada' => [
                        ['route' => 'admin.users.index',        'pattern' => 'admin.users.*',        'label' => 'Akun Mitra & User'],
                        ['route' => 'admin.vehicles.index',     'pattern' => 'admin.vehicles.*',     'label' => 'Kendaraan & Riwayat'],
                        ['route' => 'admin.testimonials.index', 'pattern' => 'admin.testimonials.*', 'label' => 'Moderasi Testimoni'],
                    ],
                    'Inventaris & Supplier' => [
                        ['route' => 'admin.suppliers.index',  'pattern' => 'admin.suppliers.*',  'label' => 'Supplier & Harga Beli'],
                        ['route' => 'admin.purchases.index',  'pattern' => 'admin.purchases.*',  'label' => 'PO Pembelian'],
                        ['route' => 'admin.stock-logs.index', 'pattern' => 'admin.stock-logs.*', 'label' => 'Audit Stock Logs'],
                    ],
                ];
            @endphp

            <nav id="admin-sidebar-nav" class="hidden lg:flex flex-col flex-1 p-4 space-y-6 overflow-y-auto" aria-label="Menu Admin">
                @foreach($navGroups as $groupLabel => $items)
                    <div class="space-y-1">
                        <div class="px-3 text-[10px] font-semibold uppercase tracking-widest text-slate-500 mb-2">{{ $groupLabel }}</div>
                        @foreach($items as $item)
                            <a href="{{ route($item['route']) }}"
                               class="flex items-center justify-between px-3 py-2 text-sm font-medium transition-colors
                                      {{ request()->routeIs($item['pattern'])
                                           ? 'bg-brand-blue text-white'
                                           : 'text-slate-400 hover:text-white hover:bg-white/8' }}">
                                <span>{{ $item['label'] }}</span>
                                @if(! empty($item['badge']))
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-amber-500 text-slate-950">
                                        {{ $item['badge'] }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach

                <div class="pt-4 mt-auto border-t border-white/10 space-y-2">
                    <a href="{{ route('home') }}" class="block px-3 py-2 text-xs text-slate-400 hover:text-white hover:bg-white/8">
                        ← Lihat Website Publik
                    </a>
                    <div class="px-3 py-1 text-xs text-slate-400 truncate">{{ auth()->user()->name }}</div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left px-3 py-2 text-xs font-semibold text-red-400 hover:bg-red-500/10 cursor-pointer">
                            Keluar
                        </button>
                    </form>
                </div>
            </nav>
        </aside>

        {{-- Main content area --}}
        <div class="flex-1 min-w-0 flex flex-col">
            <main class="flex-1 p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl w-full mx-auto">
                @if(session('success'))
                    <div class="border border-emerald-500/40 bg-emerald-500/10 px-5 py-4 text-sm text-emerald-300 flex flex-wrap items-center justify-between gap-3" role="status">
                        <span>{{ session('success') }}</span>
                        @if(session('wa_redirect_url'))
                            <a href="{{ session('wa_redirect_url') }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2 transition-colors">
                                Kirim Notifikasi WhatsApp →
                            </a>
                        @endif
                    </div>
                @endif

                @if(session('error'))
                    <div class="border border-red-500/40 bg-red-500/10 px-5 py-4 text-sm text-red-300" role="alert">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="border border-red-500/40 bg-red-500/10 px-5 py-4 text-sm text-red-300 space-y-1" role="alert">
                        <div class="font-semibold">Terdapat kesalahan input:</div>
                        <ul class="list-disc list-inside text-xs space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
