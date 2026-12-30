@extends('layouts.portal')

@section('title', 'Profil & Nomor WhatsApp – Portal Pelanggan KPM')

@section('content')
<div class="max-w-xl mx-auto glass-card p-6 sm:p-8 space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-brand-blue font-semibold">Pengaturan Akun</span>
            <h1 class="text-xl font-bold text-white font-heading">Profil &amp; Kontak WhatsApp</h1>
        </div>
        <a href="{{ route('portal.orders.index') }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <div class="bg-white/5 border border-white/10 p-4 text-xs text-slate-300 space-y-1">
        <div>Username: <strong class="text-white">{{ '@' . $user->username }}</strong></div>
        <div>Email: <strong class="text-white">{{ $user->email ?? '-' }}</strong></div>
        @if($user->google_id)
            <div class="text-emerald-400 font-semibold pt-1">✓ Terhubung dengan Google Sign-In</div>
        @endif
    </div>

    <form method="POST" action="{{ route('portal.profile.update') }}" class="space-y-4">
        @csrf @method('PUT')

        <div>
            <label for="name" class="block text-xs font-medium text-slate-300 mb-1.5">Nama Lengkap / Perusahaan</label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                   class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white focus:border-brand-blue focus:outline-none">
            @error('name') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="phone_number" class="block text-xs font-medium text-slate-300 mb-1.5">Nomor WhatsApp Aktif</label>
            <input id="phone_number" type="tel" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" required placeholder="08xxxxxxxxxx"
                   class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white focus:border-brand-blue focus:outline-none">
            <p class="text-[11px] text-slate-500 mt-1">Digunakan oleh Admin Bengkel untuk mengirim notifikasi verifikasi pembayaran, progres mobil, dan pengingat servis berkala via WhatsApp.</p>
            @error('phone_number') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-2.5 cursor-pointer">
            Simpan Perubahan
        </button>
    </form>
</div>
@endsection
