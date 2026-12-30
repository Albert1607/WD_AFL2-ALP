@extends(auth()->user()->portalLayout())

@section('title', ($user->isMitra() ? 'Profil Perusahaan' : 'Profil & Nomor WhatsApp') . ' – ' . config('bengkel.name'))

@section('content')
<div class="max-w-xl mx-auto glass-card p-6 sm:p-8 space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <span class="text-xs uppercase tracking-widest text-brand-blue font-semibold">
                {{ $user->isMitra() ? 'Identitas Mitra Perusahaan' : 'Pengaturan Akun Pelanggan' }}
            </span>
            <h1 class="text-xl font-bold text-white font-heading">
                {{ $user->isMitra() ? 'Profil Perusahaan & Penagihan' : 'Profil & Kontak WhatsApp' }}
            </h1>
        </div>
        <a href="{{ $user->isMitra() ? route('portal.mitra.dashboard') : route('portal.client.dashboard') }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <div class="bg-white/5 border border-white/10 p-4 text-xs text-slate-300 space-y-1">
        <div>Tipe Akun: <strong class="text-brand-blue">{{ $user->customer_type->label() }}</strong></div>
        <div>Username: <strong class="text-white">{{ '@' . $user->username }}</strong></div>
        <div>Email: <strong class="text-white">{{ $user->email ?? '-' }}</strong></div>
        @if($user->google_id)
            <div class="text-emerald-400 font-semibold pt-1">✓ Terhubung dengan Google Sign-In</div>
        @endif
    </div>

    <form method="POST" action="{{ route('portal.profile.update') }}" class="space-y-4">
        @csrf @method('PUT')

        @if($user->isMitra())
            <div>
                <label for="company_name" class="block text-xs font-medium text-slate-300 mb-1.5">Nama Perusahaan</label>
                <input id="company_name" type="text" name="company_name" value="{{ old('company_name', $user->company_name ?: $user->name) }}" required
                       class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white focus:border-brand-blue focus:outline-none">
                @error('company_name') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="company_address" class="block text-xs font-medium text-slate-300 mb-1.5">Alamat Lengkap Perusahaan</label>
                <textarea id="company_address" name="company_address" rows="3" required
                          class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white focus:border-brand-blue focus:outline-none">{{ old('company_address', $user->company_address) }}</textarea>
                @error('company_address') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="company_pic_name" class="block text-xs font-medium text-slate-300 mb-1.5">Nama PIC / Akuntan Perusahaan</label>
                <input id="company_pic_name" type="text" name="company_pic_name" value="{{ old('company_pic_name', $user->company_pic_name) }}" required placeholder="Contoh: Rina Kusumawati (Akuntan)"
                       class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white focus:border-brand-blue focus:outline-none">
                @error('company_pic_name') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="company_npwp" class="block text-xs font-medium text-slate-300 mb-1.5">NPWP Perusahaan (Opsional)</label>
                <input id="company_npwp" type="text" name="company_npwp" value="{{ old('company_npwp', $user->company_npwp) }}" placeholder="01.234.567.8-612.000"
                       class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white focus:border-brand-blue focus:outline-none">
                @error('company_npwp') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
            </div>
        @else
            <div>
                <label for="name" class="block text-xs font-medium text-slate-300 mb-1.5">Nama Lengkap</label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required
                       class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white focus:border-brand-blue focus:outline-none">
                @error('name') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
            </div>
        @endif

        <div>
            <label for="phone_number" class="block text-xs font-medium text-slate-300 mb-1.5">Nomor WhatsApp Aktif</label>
            <input id="phone_number" type="tel" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" required placeholder="08xxxxxxxxxx"
                   class="w-full bg-white/5 border border-white/15 px-3 py-2.5 text-sm text-white focus:border-brand-blue focus:outline-none">
            <p class="text-[11px] text-slate-500 mt-1">Digunakan untuk notifikasi verifikasi pembayaran, status servis, dan pengingat servis berkala via WhatsApp.</p>
            @error('phone_number') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-2.5 cursor-pointer">
            Simpan Perubahan
        </button>
    </form>
</div>
@endsection
