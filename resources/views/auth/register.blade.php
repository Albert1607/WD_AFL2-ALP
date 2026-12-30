@extends('layouts.app')

@section('title', 'Daftar Akun – ' . config('bengkel.name'))

@section('content')
@php
    $isMitra = old('account_type', $activeType->value) === 'MITRA';
@endphp

<div class="min-h-[75vh] flex items-center justify-center px-4 py-16">
    <div class="w-full max-w-lg glass-card p-8 flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <span class="text-xs font-semibold uppercase tracking-widest text-brand-blue">Registrasi Akun</span>
            <h1 class="text-2xl font-bold text-white font-heading">Buat Akun {{ config('bengkel.short') }}</h1>
            <p class="text-sm text-slate-400">
                Pilih jenis akun sesuai kebutuhan Anda. Pelanggan biasa dapat memakai Google, sedangkan Mitra Perusahaan mengisi email &amp; detail perusahaan secara manual.
            </p>
        </div>

        {{-- Account Type Switcher --}}
        <div class="grid grid-cols-2 gap-2 text-center text-xs font-semibold">
            <a href="{{ route('register', ['type' => 'personal']) }}"
               class="py-2.5 border transition-colors {{ ! $isMitra ? 'bg-brand-blue border-brand-blue text-white' : 'bg-white/5 border-white/15 text-slate-300 hover:text-white' }}">
                Pelanggan Biasa
            </a>
            <a href="{{ route('register', ['type' => 'mitra']) }}"
               class="py-2.5 border transition-colors {{ $isMitra ? 'bg-brand-blue border-brand-blue text-white' : 'bg-white/5 border-white/15 text-slate-300 hover:text-white' }}">
                Mitra Perusahaan
            </a>
        </div>

        @if($errors->any())
            <div class="border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-300" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        @if(! $isMitra)
            <a href="{{ route('auth.google.redirect') }}"
               class="w-full inline-flex items-center justify-center gap-3 bg-white hover:bg-slate-100 text-slate-900 text-sm font-semibold px-5 py-3 transition-colors">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.45a5.52 5.52 0 01-2.39 3.62v3h3.87c2.26-2.08 3.56-5.15 3.56-8.65z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.95-2.91l-3.87-3c-1.07.72-2.45 1.15-4.08 1.15-3.14 0-5.8-2.12-6.75-4.97H1.25v3.1A12 12 0 0012 24z"/>
                    <path fill="#FBBC05" d="M5.25 14.27A7.2 7.2 0 014.87 12c0-.79.14-1.55.38-2.27V6.63H1.25A12 12 0 000 12c0 1.94.46 3.77 1.25 5.37l4-3.1z"/>
                    <path fill="#EA4335" d="M12 4.76c1.76 0 3.35.61 4.6 1.8l3.45-3.45C17.95 1.19 15.23 0 12 0A12 12 0 001.25 6.63l4 3.1C6.2 6.88 8.86 4.76 12 4.76z"/>
                </svg>
                Daftar Cepat dengan Google
            </a>

            <div class="flex items-center gap-3 text-xs text-slate-500">
                <span class="h-px flex-1 bg-white/10"></span>
                <span>atau daftar manual dengan email</span>
                <span class="h-px flex-1 bg-white/10"></span>
            </div>
        @else
            <div class="border border-brand-blue/30 bg-brand-blue/10 px-4 py-3 text-xs text-sky-200">
                Akun <strong>Mitra Perusahaan</strong> menggunakan email &amp; kata sandi manual (tanpa login Google) dan dilengkapi data perusahaan untuk pengelolaan armada &amp; rekap tagihan bulanan.
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4" novalidate>
            @csrf
            <input type="hidden" name="account_type" value="{{ $isMitra ? 'MITRA' : 'PERSONAL' }}">

            @if($isMitra)
                <div>
                    <label for="company_name" class="block text-xs font-medium text-slate-200 mb-1.5">Nama Perusahaan</label>
                    <input id="company_name" type="text" name="company_name" value="{{ old('company_name') }}" required autofocus placeholder="Contoh: PT Logistik Nusantara"
                           class="w-full bg-white/5 border border-white/15 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none">
                    @error('company_name') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="company_address" class="block text-xs font-medium text-slate-200 mb-1.5">Alamat Perusahaan</label>
                    <textarea id="company_address" name="company_address" rows="2" required placeholder="Jl. Raya Industri No. 10, Gresik, Jawa Timur"
                              class="w-full bg-white/5 border border-white/15 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none">{{ old('company_address') }}</textarea>
                    @error('company_address') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="company_pic_name" class="block text-xs font-medium text-slate-200 mb-1.5">Nama PIC / Akuntan</label>
                        <input id="company_pic_name" type="text" name="company_pic_name" value="{{ old('company_pic_name') }}" required placeholder="Contoh: Rina (Akuntan)"
                               class="w-full bg-white/5 border border-white/15 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none">
                        @error('company_pic_name') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="company_npwp" class="block text-xs font-medium text-slate-200 mb-1.5">NPWP (Opsional)</label>
                        <input id="company_npwp" type="text" name="company_npwp" value="{{ old('company_npwp') }}" placeholder="01.234.567.8-612.000"
                               class="w-full bg-white/5 border border-white/15 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none">
                    </div>
                </div>
            @else
                <div>
                    <label for="name" class="block text-xs font-medium text-slate-200 mb-1.5">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="Contoh: Budi Santoso"
                           class="w-full bg-white/5 border border-white/15 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none">
                    @error('name') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label for="email" class="block text-xs font-medium text-slate-200 mb-1.5">{{ $isMitra ? 'Email Perusahaan (Untuk Login)' : 'Email' }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="{{ $isMitra ? 'akuntan@perusahaan.co.id' : 'nama@email.com' }}"
                       class="w-full bg-white/5 border border-white/15 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none">
                @error('email') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone_number" class="block text-xs font-medium text-slate-200 mb-1.5">Nomor WhatsApp</label>
                <input id="phone_number" type="tel" name="phone_number" value="{{ old('phone_number') }}" required placeholder="08xxxxxxxxxx"
                       class="w-full bg-white/5 border border-white/15 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none">
                @error('phone_number') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="password" class="block text-xs font-medium text-slate-200 mb-1.5">Kata Sandi (min. 6)</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="••••••••"
                           class="w-full bg-white/5 border border-white/15 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none">
                    @error('password') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-medium text-slate-200 mb-1.5">Konfirmasi Sandi</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••"
                           class="w-full bg-white/5 border border-white/15 px-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-brand-blue focus:outline-none">
                </div>
            </div>

            <x-turnstile />

            <button type="submit"
                    class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-3.5 transition-colors shadow-lg shadow-blue-900/40 cursor-pointer mt-1">
                {{ $isMitra ? 'Daftar Sebagai Mitra Perusahaan' : 'Daftar Akun Pelanggan' }}
            </button>
        </form>

        <p class="text-center text-xs text-slate-400 pt-2 border-t border-white/10">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="text-brand-blue hover:underline font-semibold">
                Masuk di sini
            </a>
        </p>
    </div>
</div>
@endsection
