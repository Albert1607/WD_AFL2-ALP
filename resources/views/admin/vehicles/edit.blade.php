@extends('layouts.admin')

@section('title', 'Edit Kendaraan – Admin KPM')

@section('content')
<div class="max-w-xl glass-card p-6 space-y-5">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-white font-heading">Edit Kendaraan: {{ $vehicle->license_plate }}</h1>
        <a href="{{ route('admin.vehicles.index') }}" class="text-xs text-slate-400 hover:text-white">← Kembali</a>
    </div>

    <form method="POST" action="{{ route('admin.vehicles.update', $vehicle) }}" class="space-y-4">
        @csrf @method('PUT')
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Pemilik</label>
            <select name="user_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                @foreach($customers as $customer)
                    <option value="{{ $customer->user_id }}" {{ old('user_id', $vehicle->user_id) == $customer->user_id ? 'selected' : '' }}>{{ $customer->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Model Kendaraan</label>
            <select name="vehicle_model_id" required class="w-full bg-[#11151c] border border-white/15 px-3 py-2 text-sm text-white">
                @foreach($vehicleModels as $model)
                    <option value="{{ $model->vehicle_model_id }}" {{ old('vehicle_model_id', $vehicle->vehicle_model_id) == $model->vehicle_model_id ? 'selected' : '' }}>{{ $model->fullName() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Nomor Plat</label>
            <input type="text" name="license_plate" value="{{ old('license_plate', $vehicle->license_plate) }}" required maxlength="15" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white uppercase">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1">Catatan</label>
            <textarea name="notes" rows="3" class="w-full bg-white/5 border border-white/15 px-3 py-2 text-sm text-white">{{ old('notes', $vehicle->notes) }}</textarea>
        </div>
        <button type="submit" class="bg-brand-blue hover:bg-blue-700 text-white text-sm font-semibold px-6 py-2.5 cursor-pointer">
            Simpan Perubahan
        </button>
    </form>
</div>
@endsection
