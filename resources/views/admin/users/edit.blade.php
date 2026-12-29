@extends('layouts.admin')

@section('title', 'Edit User – Admin KPM')

@section('content')
<div class="max-w-xl glass-card p-6 space-y-5">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-white font-heading">Edit Akun: {{ $user->name }}</h1>
        <a href="{{ route('admin.users.index') }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">
        @csrf @method('PUT')
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Nama Lengkap / Perusahaan</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Username</label>
            <input type="text" name="username" value="{{ old('username', $user->username) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">No. WhatsApp / Telepon</label>
            <input type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Role</label>
            <select name="role" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                @foreach($roles as $r)
                    <option value="{{ $r->value }}" {{ old('role', $user->role->value) === $r->value ? 'selected' : '' }}>{{ $r->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Kata Sandi Baru (Kosongkan jika tidak diubah)</label>
            <input type="password" name="password" minlength="6" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>
        <button type="submit" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-2.5 cursor-pointer">
            Simpan Perubahan
        </button>
    </form>
</div>
@endsection
