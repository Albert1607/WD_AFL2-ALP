<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title', 'Dashboard Pelanggan – ' . config('bengkel.name'))</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/global/logo-kardiputramotor.jpeg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-full flex flex-col bg-[#0B0D10] text-slate-200 antialiased selection:bg-brand-blue selection:text-white">
    <div class="fixed inset-0 pointer-events-none overflow-hidden" aria-hidden="true">
        <div class="glow-red -top-32 -right-32"></div>
        <div class="glow-blue bottom-0 -left-48"></div>
    </div>

    <header class="sticky top-0 z-50 glass-nav">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-4">
                <div class="flex items-center gap-6">
                    <a href="{{ route('portal.client.dashboard') }}" class="flex items-center gap-3">
                        <img src="{{ asset('images/global/logo-kardiputramotor.jpeg') }}" alt="Logo {{ config('bengkel.name') }}" class="w-8 h-8 object-contain">
                        <div class="leading-tight">
                            <span class="block text-sm font-bold text-white font-heading">Portal Pelanggan</span>
                            <span class="block text-[10px] text-brand-blue font-semibold uppercase tracking-widest">{{ config('bengkel.name') }}</span>
                        </div>
                    </a>

                    <nav class="hidden md:flex items-center gap-1" aria-label="Navigasi Pelanggan">
                        <a href="{{ route('portal.client.dashboard') }}"
                           class="px-3.5 py-2 text-sm font-medium transition-colors {{ request()->routeIs('portal.client.dashboard', 'portal.orders.*') ? 'text-white bg-white/10' : 'text-slate-400 hover:text-white hover:bg-white/8' }}">
                            Beranda Saya
                        </a>
                        <a href="{{ route('portal.vehicles.index') }}"
                           class="px-3.5 py-2 text-sm font-medium transition-colors {{ request()->routeIs('portal.vehicles.*') ? 'text-white bg-white/10' : 'text-slate-400 hover:text-white hover:bg-white/8' }}">
                            Mobil Saya
                        </a>
                        <a href="{{ route('portal.bookings.create') }}"
                           class="px-3.5 py-2 text-sm font-medium transition-colors {{ request()->routeIs('portal.bookings.*') ? 'text-white bg-white/10' : 'text-slate-400 hover:text-white hover:bg-white/8' }}">
                            Booking Servis
                        </a>
                        <a href="{{ route('portal.profile.edit') }}"
                           class="px-3.5 py-2 text-sm font-medium transition-colors {{ request()->routeIs('portal.profile.*') ? 'text-white bg-white/10' : 'text-slate-400 hover:text-white hover:bg-white/8' }}">
                            Profil &amp; WA
                        </a>
                        <a href="{{ route('products.index') }}"
                           class="px-3.5 py-2 text-sm font-medium text-slate-400 hover:text-white hover:bg-white/8 transition-colors">
                            Katalog
                        </a>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline text-xs font-medium text-slate-300 border border-white/10 bg-white/5 px-3 py-1.5">
                        {{ auth()->user()->name }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-slate-300 hover:text-white border border-white/15 hover:bg-white/10 transition-colors cursor-pointer">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>

            <nav class="flex md:hidden items-center gap-2 pb-3 overflow-x-auto text-xs" aria-label="Navigasi Mobile Pelanggan">
                <a href="{{ route('portal.client.dashboard') }}" class="shrink-0 px-3 py-1.5 {{ request()->routeIs('portal.client.dashboard', 'portal.orders.*') ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Beranda</a>
                <a href="{{ route('portal.vehicles.index') }}" class="shrink-0 px-3 py-1.5 {{ request()->routeIs('portal.vehicles.*') ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Mobil Saya</a>
                <a href="{{ route('portal.bookings.create') }}" class="shrink-0 px-3 py-1.5 {{ request()->routeIs('portal.bookings.*') ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Booking</a>
                <a href="{{ route('portal.profile.edit') }}" class="shrink-0 px-3 py-1.5 {{ request()->routeIs('portal.profile.*') ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Profil &amp; WA</a>
                <a href="{{ route('products.index') }}" class="shrink-0 px-3 py-1.5 bg-white/5 text-slate-300">Katalog</a>
            </nav>
        </div>
    </header>

    <main class="flex-1 relative z-10 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        @if(! auth()->user()->phone_number && ! request()->routeIs('portal.profile.*'))
            <div class="border border-amber-500/40 bg-amber-500/10 px-5 py-3.5 text-xs text-amber-200 flex flex-wrap items-center justify-between gap-3">
                <span>Nomor WhatsApp Anda belum terisi. Lengkapi nomor WA agar mekanik &amp; admin dapat mengirim notifikasi progres mobil Anda.</span>
                <a href="{{ route('portal.profile.edit') }}" class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold px-3.5 py-1.5">
                    Lengkapi Nomor WA →
                </a>
            </div>
        @endif

        @if(session('success'))
            <div class="border border-emerald-500/40 bg-emerald-500/10 px-5 py-4 text-sm text-emerald-300 flex flex-wrap items-center justify-between gap-3" role="status">
                <span>{{ session('success') }}</span>
                @if(session('wa_redirect_url'))
                    <a href="{{ session('wa_redirect_url') }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2 transition-colors">
                        Konfirmasi via WhatsApp →
                    </a>
                @endif
            </div>
        @endif

        @if(session('error'))
            <div class="border border-red-500/40 bg-red-500/10 px-5 py-4 text-sm text-red-300" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
