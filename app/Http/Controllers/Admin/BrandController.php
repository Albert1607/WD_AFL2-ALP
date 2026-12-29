<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BrandType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBrandRequest;
use App\Models\Brand;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class BrandController extends Controller
{
    public function index(): View
    {
        $brands = Brand::withCount(['vehicleModels', 'products'])
            ->orderBy('name')
            ->paginate(15);

        return view('admin.brands.index', [
            'brands' => $brands,
            'types' => BrandType::cases(),
        ]);
    }

    public function store(StoreBrandRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('logo');

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        }

        Brand::create($data);

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'Merk baru berhasil ditambahkan.');
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.edit', [
            'brand' => $brand,
            'types' => BrandType::cases(),
        ]);
    }

    public function update(StoreBrandRequest $request, Brand $brand): RedirectResponse
    {
        $data = $request->safe()->except('logo');
        $oldLogo = $brand->logo;

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        }

        $brand->update($data);

        if ($request->hasFile('logo') && $oldLogo && str_starts_with($oldLogo, 'brands/')) {
            Storage::disk('public')->delete($oldLogo);
        }

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'Merk berhasil diperbarui.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if ($brand->vehicleModels()->exists() || $brand->products()->exists()) {
            return back()->with('error', 'Merk tidak dapat dihapus karena masih digunakan oleh model kendaraan atau produk.');
        }

        if ($brand->logo && str_starts_with($brand->logo, 'brands/')) {
            Storage::disk('public')->delete($brand->logo);
        }

        $brand->delete();

        return redirect()
            ->route('admin.brands.index')
            ->with('success', 'Merk berhasil dihapus.');
    }
}
