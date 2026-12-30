@extends('layouts.app')

@section('title', 'Masuk Akun – ' . config('bengkel.name'))

@section('content')
<div class="min-h-[75vh] flex items-center justify-center px-4 py-16">
    <div class="w-full max-w-md glass-card p-8 flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <span class="text-xs font-semibold uppercase tracking-widest text-brand-blue">Masuk Akun</span>
            <h1 class="text-2xl font-bold text-white font-heading">Masuk ke {{ config('bengkel.name') }}</h1>
            <p class="text-sm text-slate-400">
                Pelanggan biasa dapat langsung masuk dengan Google. Mitra Perusahaan &amp; Admin masuk menggunakan Email/Username dan Kata Sandi manual.
            </p>
        </div>

        @if(str_contains((string) session('url.intended'), '/portal/bookings'))
            <div class="border border-brand-blue/40 bg-brand-blue/10 px-4 py-3 text-xs text-sky-200" role="status">
                Silakan masuk (atau daftar / login dengan Google) terlebih dahulu untuk melanjutkan booking servis yang Anda pilih.
            </div>
        @endif

        @if($errors->any())
            <div class="border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-300" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Google OAuth (Personal Customers only) --}}
        <div class="space-y-2">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pelanggan Biasa (Pribadi)</div>
            <a href="{{ route('auth.google.redirect') }}"
               class="w-full inline-flex items-center justify-center gap-3 bg-white hover:bg-slate-100 text-slate-900 text-sm font-semibold px-5 py-3 transition-colors">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.45a5.52 5.52 0 01-2.39 3.62v3h3.87c2.26-2.08 3.56-5.15 3.56-8.65z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.95-2.91l-3.87-3c-1.07.72-2.45 1.15-4.08 1.15-3.14 0-5.8-2.12-6.75-4.97H1.25v3.1A12 12 0 0012 24z"/>
                    <path fill="#FBBC05" d="M5.25 14.27A7.2 7.2 0 014.87 12c0-.79.14-1.55.38-2.27V6.63H1.25A12 12 0 000 12c0 1.94.46 3.77 1.25 5.37l4-3.1z"/>
                    <path fill="#EA4335" d="M12 4.76c1.76 0 3.35.61 4.6 1.8l3.45-3.45C17.95 1.19 15.23 0 12 0A12 12 0 001.25 6.63l4 3.1C6.2 6.88 8.86 4.76 12 4.76z"/>
                </svg>
                Masuk dengan Google
            </a>
        </div>

        <div class="flex items-center gap-3 text-xs text-slate-500">
            <span class="h-px flex-1 bg-white/10"></span>
            <span>Mitra Perusahaan / Email Manual</span>
            <span class="h-px flex-1 bg-white/10"></span>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5" novalidate>
            @csrf

            <div class="flex flex-col gap-2">
                <label for="username" class="text-sm font-medium text-slate-200">
                    Email atau Username
                </label>
                <input
                    id="username"
                    type="text"
                    name="username"
                    value="{{ old('username') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="email@perusahaan.co.id atau username"
                    aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
                    @error('username') aria-describedby="username-error" @enderror
                    class="w-full bg-white/5 border {{ $errors->has('username') ? 'border-red-500/70' : 'border-white/15' }} px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none transition-colors"
                >
                @error('username')
                    <p id="username-error" class="text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="password" class="text-sm font-medium text-slate-200">
                    Kata Sandi
                </label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••"
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    @error('password') aria-describedby="password-error" @enderror
                    class="w-full bg-white/5 border {{ $errors->has('password') ? 'border-red-500/70' : 'border-white/15' }} px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none transition-colors"
                >
                @error('password')
                    <p id="password-error" class="text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <label class="inline-flex items-center gap-2.5 text-sm text-slate-300 select-none cursor-pointer">
                <input
                    type="checkbox"
                    name="remember"
                    value="1"
                    {{ old('remember') ? 'checked' : '' }}
                    class="w-4 h-4 accent-brand-blue bg-white/5 border border-white/20"
                >
                Ingat saya di perangkat ini
            </label>

            <x-turnstile />

            <button
                type="submit"
                class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-3.5 transition-colors shadow-lg shadow-blue-900/40 cursor-pointer"
            >
                Masuk
            </button>
        </form>

        <div class="text-center text-xs text-slate-400 pt-2 border-t border-white/10 space-y-1.5">
            <div>
                Belum punya akun?
                <a href="{{ route('register') }}" class="text-brand-blue hover:underline font-semibold">Daftar Pelanggan</a>
                ·
                <a href="{{ route('register', ['type' => 'mitra']) }}" class="text-sky-300 hover:underline font-semibold">Daftar Mitra Perusahaan</a>
            </div>
        </div>
    </div>
</div>
@endsection
