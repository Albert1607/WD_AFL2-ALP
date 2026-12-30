@extends('layouts.admin')

@section('title', 'Edit User – Admin KPM')

@section('content')
<div class="max-w-xl glass-card p-6 space-y-5">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-white font-heading">Edit Akun: {{ $user->displayCompanyOrName() }}</h1>
        <a href="{{ route('admin.users.index') }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">
        @csrf @method('PUT')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1">Role</label>
                <select id="edit-user-role" name="role" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    @foreach($roles as $r)
                        <option value="{{ $r->value }}" {{ old('role', $user->role->value) === $r->value ? 'selected' : '' }}>{{ $r->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div id="edit-customer-type-wrap">
                <label class="block text-xs font-medium text-slate-300 mb-1">Tipe Pelanggan</label>
                <select id="edit-user-customer-type" name="customer_type" class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                    @foreach($customerTypes as $ct)
                        <option value="{{ $ct->value }}" {{ old('customer_type', $user->customer_type?->value ?? 'PERSONAL') === $ct->value ? 'selected' : '' }}>{{ $ct->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Nama Akun / Pemilik</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Username</label>
            <input type="text" name="username" value="{{ old('username', $user->username) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Email (Wajib untuk Mitra)</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">No. WhatsApp / Telepon</label>
            <input type="text" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>

        <div id="edit-mitra-company-fields" class="hidden space-y-3 p-4 border border-brand-blue/40 bg-brand-blue/5">
            <div class="text-xs font-bold uppercase tracking-wider text-sky-300">Detail Mitra Perusahaan</div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Nama Perusahaan</label>
                <input type="text" name="company_name" value="{{ old('company_name', $user->company_name) }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Alamat Perusahaan</label>
                <textarea name="company_address" rows="2" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">{{ old('company_address', $user->company_address) }}</textarea>
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">Nama PIC / Akuntan</label>
                <input type="text" name="company_pic_name" value="{{ old('company_pic_name', $user->company_pic_name) }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="block text-xs text-slate-300 mb-1">NPWP (Opsional)</label>
                <input type="text" name="company_npwp" value="{{ old('company_npwp', $user->company_npwp) }}" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
            </div>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const roleSelect = document.getElementById('edit-user-role');
    const typeWrap = document.getElementById('edit-customer-type-wrap');
    const typeSelect = document.getElementById('edit-user-customer-type');
    const companyBox = document.getElementById('edit-mitra-company-fields');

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
