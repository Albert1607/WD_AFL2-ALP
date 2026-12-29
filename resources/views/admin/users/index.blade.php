@extends('layouts.admin')

@section('title', 'Manajemen Akun User & Mitra – Admin KPM')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-white font-heading">Akun Mitra, Walk-in &amp; Admin</h1>
        <p class="text-sm text-slate-400">Kelola akun perusahaan mitra (untuk akses Portal), profil walk-in, serta admin bengkel.</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-4 glass-card p-6 space-y-4">
        <h2 class="text-base font-bold text-white font-heading">Tambah Akun Baru</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Nama Lengkap / Perusahaan</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Email (Opsional untuk walk-in)</label>
                <input type="email" name="email" value="{{ old('email') }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">No. WhatsApp / Telepon</label>
                <input type="text" name="phone_number" value="{{ old('phone_number') }}" placeholder="08xxxxxxxxxx" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Role</label>
                <select name="role" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    @foreach($roles as $r)
                        <option value="{{ $r->value }}" {{ old('role', 'CUSTOMER') === $r->value ? 'selected' : '' }}>{{ $r->label() }} ({{ $r->value }})</option>
                    @endforeach
                </select>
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
                <a href="{{ route('admin.users.index') }}" class="px-3 py-1.5 {{ ! $role && ! $showTrashed ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Semua Aktif</a>
                <a href="{{ route('admin.users.index', ['role' => 'CUSTOMER']) }}" class="px-3 py-1.5 {{ strtoupper((string) $role) === 'CUSTOMER' ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Customer / Mitra</a>
                <a href="{{ route('admin.users.index', ['role' => 'ADMIN']) }}" class="px-3 py-1.5 {{ strtoupper((string) $role) === 'ADMIN' ? 'bg-brand-blue text-white' : 'bg-white/5 text-slate-300' }}">Admin</a>
                <a href="{{ route('admin.users.index', ['trashed' => 1]) }}" class="px-3 py-1.5 {{ $showTrashed ? 'bg-amber-600 text-white' : 'bg-white/5 text-slate-300' }}">Arsip</a>
            </div>
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama / username / WA..." class="bg-white/5 border border-white/15 px-3 py-1.5 text-xs text-white">
                <button type="submit" class="bg-white/10 hover:bg-brand-blue text-white text-xs font-semibold px-3 py-1.5 cursor-pointer">Cari</button>
            </form>
        </div>

        <div class="glass-card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-white/10 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Nama &amp; Akun</th>
                        <th class="px-4 py-3">Kontak</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Armada / Order</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/8">
                    @forelse($users as $user)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-white">{{ $user->name }}</div>
                                <div class="text-xs text-slate-500">{{ '@' . $user->username }}{{ $user->email ? ' · ' . $user->email : '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-300">{{ $user->phone_number ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-[10px] font-semibold uppercase border {{ $user->isAdmin() ? 'border-brand-blue/50 bg-brand-blue/15 text-sky-300' : 'border-white/15 bg-white/5 text-slate-300' }}">
                                    {{ $user->role->value }}
                                </span>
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
@endsection
