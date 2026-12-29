<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $showTrashed = $request->boolean('trashed');

        $query = Vehicle::with(['user', 'vehicleModel.brand'])
            ->withCount('sales');

        if ($showTrashed) {
            $query->onlyTrashed();
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('license_plate', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->withTrashed()->where('name', 'like', "%{$search}%"));
            });
        }

        $vehicles = $query->orderBy('vehicle_id')->paginate(15)->withQueryString();
        $customers = User::customers()->orderBy('name')->get();
        $vehicleModels = VehicleModel::with('brand')->orderBy('brand_id')->orderBy('name')->get();

        return view('admin.vehicles.index', compact('vehicles', 'customers', 'vehicleModels', 'search', 'showTrashed'));
    }

    public function store(Request $request): RedirectResponse
    {
        $plate = strtoupper(trim((string) $request->input('license_plate')));
        $request->merge(['license_plate' => $plate]);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,user_id'],
            'vehicle_model_id' => ['required', 'integer', 'exists:vehicle_models,vehicle_model_id'],
            'license_plate' => ['required', 'string', 'max:15', 'unique:vehicles,license_plate'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        Vehicle::create($validated);

        return redirect()
            ->route('admin.vehicles.index')
            ->with('success', "Kendaraan {$plate} berhasil didaftarkan.");
    }

    public function edit(Vehicle $vehicle): View
    {
        $customers = User::customers()->orderBy('name')->get();
        $vehicleModels = VehicleModel::with('brand')->orderBy('brand_id')->orderBy('name')->get();

        return view('admin.vehicles.edit', compact('vehicle', 'customers', 'vehicleModels'));
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $plate = strtoupper(trim((string) $request->input('license_plate')));
        $request->merge(['license_plate' => $plate]);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,user_id'],
            'vehicle_model_id' => ['required', 'integer', 'exists:vehicle_models,vehicle_model_id'],
            'license_plate' => ['required', 'string', 'max:15', Rule::unique('vehicles', 'license_plate')->ignore($vehicle->vehicle_id, 'vehicle_id')],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $vehicle->update($validated);

        return redirect()
            ->route('admin.vehicles.index')
            ->with('success', "Kendaraan {$vehicle->license_plate} berhasil diperbarui.");
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $plate = $vehicle->license_plate;
        $vehicle->delete();

        return redirect()
            ->route('admin.vehicles.index')
            ->with('success', "Kendaraan {$plate} berhasil diarsipkan.");
    }

    public function restore(int $vehicleId): RedirectResponse
    {
        $vehicle = Vehicle::onlyTrashed()->findOrFail($vehicleId);
        $vehicle->restore();

        return redirect()
            ->route('admin.vehicles.index')
            ->with('success', "Kendaraan {$vehicle->license_plate} berhasil dipulihkan.");
    }

    public function history(int $vehicleId): View
    {
        $vehicle = Vehicle::withTrashed()
            ->with(['user', 'vehicleModel.brand'])
            ->findOrFail($vehicleId);

        $sales = $vehicle->sales()
            ->with(['items.product.category', 'payments', 'cashier', 'testimonial'])
            ->latest('created_at')
            ->get();

        return view('admin.vehicles.history', compact('vehicle', 'sales'));
    }
}
