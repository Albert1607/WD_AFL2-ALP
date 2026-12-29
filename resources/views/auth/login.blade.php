@extends('layouts.app')

@section('title', 'Masuk Akun – ' . config('bengkel.name'))

@section('content')
<div class="min-h-[75vh] flex items-center justify-center px-4 py-16">
    <div class="w-full max-w-md glass-card p-8 flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <span class="text-xs font-semibold uppercase tracking-widest text-brand-blue">Akses Terbatas</span>
            <h1 class="text-2xl font-bold text-white font-heading">Masuk ke Sistem {{ config('bengkel.short') }}</h1>
            <p class="text-sm text-slate-400">
                Masukkan akun Admin Bengkel atau Customer Mitra Perusahaan untuk mengakses portal Anda.
            </p>
        </div>

        @if($errors->any())
            <div class="border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-300" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5" novalidate>
            @csrf

            <div class="flex flex-col gap-2">
                <label for="username" class="text-sm font-medium text-slate-200">
                    Username atau Email
                </label>
                <input
                    id="username"
                    type="text"
                    name="username"
                    value="{{ old('username') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="Masukkan username atau email"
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
    </div>
</div>
@endsection
