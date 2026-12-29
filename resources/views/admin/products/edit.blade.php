@extends('layouts.admin')

@section('title', 'Edit Produk / Jasa – Admin KPM')

@section('content')
<div class="max-w-3xl glass-card p-6 space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-white font-heading">Edit: {{ $product->name }}</h1>
        <a href="{{ route('admin.products.index') }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf @method('PUT')
        @include('admin.products._form', ['product' => $product])
        <button type="submit" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-2.5 cursor-pointer">
            Simpan Perubahan
        </button>
    </form>
</div>
@endsection
