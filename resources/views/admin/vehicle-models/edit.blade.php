@extends('layouts.admin')

@section('title', 'Edit Model Kendaraan – Admin KPM')

@section('content')
<div class="max-w-xl glass-card p-6 space-y-5">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-white font-heading">Edit Model Kendaraan</h1>
        <a href="{{ route('admin.vehicle-models.index') }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <form method="POST" action="{{ route('admin.vehicle-models.update', $vehicleModel) }}" class="space-y-4">
        @csrf @method('PUT')
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Merk Kendaraan</label>
            <select name="brand_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                @foreach($vehicleBrands as $brand)
                    <option value="{{ $brand->brand_id }}" {{ old('brand_id', $vehicleModel->brand_id) == $brand->brand_id ? 'selected' : '' }}>{{ $brand->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Model</label>
            <input type="text" name="name" value="{{ old('name', $vehicleModel->name) }}" required class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">
        </div>
        <button type="submit" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-2.5 cursor-pointer">
            Simpan Perubahan
        </button>
    </form>
</div>
@endsection
