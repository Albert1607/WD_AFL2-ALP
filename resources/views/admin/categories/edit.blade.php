@extends('layouts.admin')

@section('title', 'Edit Kategori – Admin KPM')

@section('content')
<div class="max-w-xl glass-card p-6 space-y-5">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-white font-heading">Edit Kategori: {{ $category->name }}</h1>
        <a href="{{ route('admin.categories.index') }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="space-y-4">
        @csrf @method('PUT')
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Kategori</label>
            <input type="text" name="name" value="{{ old('name', $category->name) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Slug</label>
            <input type="text" name="slug" value="{{ old('slug', $category->slug) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Tipe</label>
            <select name="type" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                @foreach($types as $type)
                    <option value="{{ $type->value }}" {{ old('type', $category->type->value) === $type->value ? 'selected' : '' }}>{{ $type->label() }} ({{ $type->value }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Deskripsi</label>
            <textarea name="description" rows="3" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">{{ old('description', $category->description) }}</textarea>
        </div>
        <button type="submit" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-2.5 cursor-pointer">
            Simpan Perubahan
        </button>
    </form>
</div>
@endsection
