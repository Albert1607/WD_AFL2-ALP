@extends('layouts.admin')

@section('title', 'Edit Merk – Admin KPM')

@section('content')
<div class="max-w-xl glass-card p-6 space-y-5">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-white font-heading">Edit Merk: {{ $brand->name }}</h1>
        <a href="{{ route('admin.brands.index') }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <form method="POST" action="{{ route('admin.brands.update', $brand) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf @method('PUT')
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Merk</label>
            <input type="text" name="name" value="{{ old('name', $brand->name) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white focus:border-brand-blue focus:outline-none">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Tipe Merk</label>
            <select name="type" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                @foreach($types as $type)
                    <option value="{{ $type->value }}" {{ old('type', $brand->type->value) === $type->value ? 'selected' : '' }}>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Deskripsi</label>
            <textarea name="description" rows="3" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">{{ old('description', $brand->description) }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Ganti Logo (Opsional)</label>
            @if($brand->logoUrl())
                <img src="{{ $brand->logoUrl() }}" alt="{{ $brand->name }}" class="h-10 mb-2 bg-white/5 p-1 object-contain">
            @endif
            <input type="file" name="logo" accept="image/*" class="w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3 file:border-0 file:bg-brand-blue file:text-white">
        </div>
        <button type="submit" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-2.5 cursor-pointer">
            Simpan Perubahan
        </button>
    </form>
</div>
@endsection
