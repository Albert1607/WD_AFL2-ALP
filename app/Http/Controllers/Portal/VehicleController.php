<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $vehicles = $request->user()
            ->vehicles()
            ->with(['vehicleModel.brand'])
            ->withCount('sales')
            ->orderBy('vehicle_id')
            ->get();

        $vehicleModels = VehicleModel::with('brand')
            ->orderBy('brand_id')
            ->orderBy('name')
            ->get();

        return view('portal.vehicles.index', compact('vehicles', 'vehicleModels'));
    }

    public function store(Request $request): RedirectResponse
    {
        $plate = strtoupper(trim((string) $request->input('license_plate')));
        $request->merge(['license_plate' => $plate]);

        $validated = $request->validate([
            'vehicle_model_id' => ['required', 'integer', 'exists:vehicle_models,vehicle_model_id'],
            'license_plate' => ['required', 'string', 'max:15', 'unique:vehicles,license_plate'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'vehicle_model_id.required' => 'Model kendaraan wajib dipilih.',
            'license_plate.required' => 'Nomor plat kendaraan wajib diisi.',
            'license_plate.unique' => 'Nomor plat ini sudah terdaftar di sistem.',
        ]);

        $request->user()->vehicles()->create($validated);

        return redirect()
            ->route('portal.vehicles.index')
            ->with('success', "Kendaraan {$plate} berhasil ditambahkan ke garasi armada.");
    }

    public function edit(Vehicle $vehicle): View
    {
        Gate::authorize('update', $vehicle);

        $vehicleModels = VehicleModel::with('brand')
            ->orderBy('brand_id')
            ->orderBy('name')
            ->get();

        return view('portal.vehicles.edit', compact('vehicle', 'vehicleModels'));
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('update', $vehicle);

        $plate = strtoupper(trim((string) $request->input('license_plate')));
        $request->merge(['license_plate' => $plate]);

        $validated = $request->validate([
            'vehicle_model_id' => ['required', 'integer', 'exists:vehicle_models,vehicle_model_id'],
            'license_plate' => ['required', 'string', 'max:15', Rule::unique('vehicles', 'license_plate')->ignore($vehicle->vehicle_id, 'vehicle_id')],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $vehicle->update($validated);

        return redirect()
            ->route('portal.vehicles.index')
            ->with('success', "Kendaraan {$vehicle->license_plate} berhasil diperbarui.");
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        Gate::authorize('delete', $vehicle);

        $plate = $vehicle->license_plate;
        $vehicle->delete();

        return redirect()
            ->route('portal.vehicles.index')
            ->with('success', "Kendaraan {$plate} berhasil dihapus dari daftar aktif.");
    }

    public function history(Vehicle $vehicle): View
    {
        Gate::authorize('view', $vehicle);

        $vehicle->load(['vehicleModel.brand']);

        $sales = $vehicle->sales()
            ->with(['items.product.category', 'payments', 'testimonial'])
            ->latest('created_at')
            ->get();

        return view('portal.vehicles.history', compact('vehicle', 'sales'));
    }
}
