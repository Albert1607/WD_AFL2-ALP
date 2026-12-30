@extends('layouts.admin')

@section('title', 'Manajemen Akun User & Mitra – Admin KPM')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white font-heading">Akun Mitra Perusahaan, Pelanggan &amp; Admin</h1>
        <p class="text-sm text-slate-400">Kelola akun Mitra Perusahaan (email manual + detail perusahaan), pelanggan pribadi/Google, serta admin bengkel.</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Tambah Akun Baru</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3.5">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1">Role</label>
                    <select id="user-role" name="role" required class="w-full bg-[#11151c] border border-white/15 px-2.5 py-2 text-xs text-white">
                        @foreach($roles as $r)
                            <option value="{{ $r->value }}" {{ old('role', 'CUSTOMER') === $r->value ? 'selected' : '' }}>{{ $r->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="customer-type-wrap">
                    <label class="block text-xs font-medium text-slate-300 mb-1">Tipe Pelanggan</label>
                    <select id="user-customer-type" name="customer_type" class="w-full bg-[#11151c] border border-white/15 px-2.5 py-2 text-xs text-white">
                        @foreach($customerTypes as $ct)
                            <option value="{{ $ct->value }}" {{ old('customer_type', 'PERSONAL') === $ct->value ? 'selected' : '' }}>{{ $ct->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Nama Akun / Pemilik</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Email (Wajib untuk Mitra)</label>
                <input type="email" name="email" value="{{ old('email') }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">No. WhatsApp / Telepon</label>
                <input type="text" name="phone_number" value="{{ old('phone_number') }}" placeholder="08xxxxxxxxxx" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>

            {{-- Mitra company details --}}
            <div id="mitra-company-fields" class="hidden space-y-3 p-3.5 border border-brand-blue/40 bg-brand-blue/5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-sky-300">Detail Mitra Perusahaan</div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Nama Perusahaan</label>
                    <input type="text" name="company_name" value="{{ old('company_name') }}" placeholder="PT / CV ..." class="w-full bg-white/5 border border-white/15 px-3 py-1.5 text-xs text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Alamat Perusahaan</label>
                    <textarea name="company_address" rows="2" class="w-full bg-white/5 border border-white/15 px-3 py-1.5 text-xs text-white">{{ old('company_address') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">Nama PIC / Akuntan</label>
                    <input type="text" name="company_pic_name" value="{{ old('company_pic_name') }}" placeholder="Contoh: Rina (Akuntan)" class="w-full bg-white/5 border border-white/15 px-3 py-1.5 text-xs text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-300 mb-1">NPWP (Opsional)</label>
                    <input type="text" name="company_npwp" value="{{ old('company_npwp') }}" class="w-full bg-white/5 border border-white/15 px-3 py-1.5 text-xs text-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Kata Sandi</label>
                <input type="password" name="password" required minlength="6" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <button type="submit" class="w-full bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold py-2.5 cursor-pointer">
                Simpan Akun
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 space-y-4">
        <div class="glass-card p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="{{ route('admin.users.index') }}" class="px-3 py-1.5 {{ ! $role && ! $customerType && ! $showTrashed ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Semua</a>
                <a href="{{ route('admin.users.index', ['customer_type' => 'MITRA']) }}" class="px-3 py-1.5 {{ strtoupper((string) $customerType) === 'MITRA' ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Mitra Perusahaan</a>
                <a href="{{ route('admin.users.index', ['customer_type' => 'PERSONAL']) }}" class="px-3 py-1.5 {{ strtoupper((string) $customerType) === 'PERSONAL' ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Pelanggan Biasa</a>
                <a href="{{ route('admin.users.index', ['role' => 'ADMIN']) }}" class="px-3 py-1.5 {{ strtoupper((string) $role) === 'ADMIN' ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Admin</a>
                <a href="{{ route('admin.users.index', ['trashed' => 1]) }}" class="px-3 py-1.5 {{ $showTrashed ? 'bg-amber-600 text-white' : 'bg-white/5 text-slate-300' }}">Arsip</a>
            </div>
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama / perusahaan / WA..." class="bg-white/5 border border-white/15 px-3 py-1.5 text-xs text-white">
                <button type="submit" class="bg-white/10 hover:bg-brand-blue text-white text-xs font-semibold px-3 py-1.5 cursor-pointer">Cari</button>
            </form>
        </div>

        <div class="glass-card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Nama &amp; Perusahaan</th>
                        <th class="px-4 py-3">Kontak</th>
                        <th class="px-4 py-3">Tipe</th>
                        <th class="px-4 py-3">Armada / Order</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/8">
                    @forelse($users as $user)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-white">{{ $user->displayCompanyOrName() }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ '@' . $user->username }}{{ $user->email ? ' · ' . $user->email : '' }}
                                    @if($user->google_id) <span class="text-emerald-400">· Google</span> @endif
                                </div>
                                @if($user->isMitra() && $user->company_address)
                                    <div class="text-[11px] text-slate-400 mt-0.5 line-clamp-1">
                                        {{ $user->company_pic_name ? 'PIC: ' . $user->company_pic_name . ' · ' : '' }}{{ $user->company_address }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-300">{{ $user->phone_number ?? '-' }}</td>
                            <td class="px-4 py-3">
                                @if($user->isAdmin())
                                    <span class="px-2 py-0.5 text-[10px] font-semibold uppercase border border-brand-blue/50 bg-brand-blue/15 text-sky-300">ADMIN</span>
                                @elseif($user->isMitra())
                                    <span class="px-2 py-0.5 text-[10px] font-semibold uppercase border border-emerald-500/40 bg-emerald-500/15 text-emerald-300">MITRA</span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-semibold uppercase border border-white/15 bg-white/5 text-slate-300">PELANGGAN</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-400">{{ $user->vehicles_count }} mobil · {{ $user->sales_count }} order</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                @if($showTrashed)
                                    <form method="POST" action="{{ route('admin.users.restore', $user->user_id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-xs text-emerald-400 hover:underline cursor-pointer">Pulihkan</button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.users.edit', $user) }}" class="text-xs text-brand-blue hover:underline">Edit</a>
                                    @if(auth()->id() !== $user->user_id)
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline" onsubmit="return confirm('Arsipkan akun ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-xs text-red-400 hover:underline cursor-pointer">Arsipkan</button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada data user.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if($users->hasPages())
                <div class="p-4 border-t border-white/8">{{ $users->links('vendor.pagination.dark') }}</div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const roleSelect = document.getElementById('user-role');
    const typeWrap = document.getElementById('customer-type-wrap');
    const typeSelect = document.getElementById('user-customer-type');
    const companyBox = document.getElementById('mitra-company-fields');

    const sync = () => {
        const isCustomer = roleSelect.value === 'CUSTOMER';
        typeWrap.classList.toggle('hidden', !isCustomer);
        companyBox.classList.toggle('hidden', !(isCustomer && typeSelect.value === 'MITRA'));
    };

    roleSelect.addEventListener('change', sync);
    typeSelect.addEventListener('change', sync);
    sync();
});
</script>
@endpush
@endsection
