<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BrandType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVehicleModelRequest;
use App\Models\Brand;
use App\Models\VehicleModel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class VehicleModelController extends Controller
{
    public function index(): View
    {
        $models = VehicleModel::with('brand')
            ->withCount('vehicles')
            ->orderBy('brand_id')
            ->orderBy('name')
            ->paginate(15);

        $vehicleBrands = Brand::whereIn('type', [BrandType::Vehicle, BrandType::Both])
            ->orderBy('name')
            ->get();

        return view('admin.vehicle-models.index', compact('models', 'vehicleBrands'));
    }

    public function store(StoreVehicleModelRequest $request): RedirectResponse
    {
        VehicleModel::create($request->validated());

        return redirect()
            ->route('admin.vehicle-models.index')
            ->with('success', 'Model kendaraan berhasil ditambahkan.');
    }

    public function edit(VehicleModel $vehicleModel): View
    {
        $vehicleBrands = Brand::whereIn('type', [BrandType::Vehicle, BrandType::Both])
            ->orderBy('name')
            ->get();

        return view('admin.vehicle-models.edit', compact('vehicleModel', 'vehicleBrands'));
    }

    public function update(StoreVehicleModelRequest $request, VehicleModel $vehicleModel): RedirectResponse
    {
        $vehicleModel->update($request->validated());

        return redirect()
            ->route('admin.vehicle-models.index')
            ->with('success', 'Model kendaraan berhasil diperbarui.');
    }

    public function destroy(VehicleModel $vehicleModel): RedirectResponse
    {
        if ($vehicleModel->vehicles()->withTrashed()->exists()) {
            return back()->with('error', 'Model kendaraan tidak dapat dihapus karena masih terdaftar pada unit kendaraan.');
        }

        $vehicleModel->delete();

        return redirect()
            ->route('admin.vehicle-models.index')
            ->with('success', 'Model kendaraan berhasil dihapus.');
    }
}
