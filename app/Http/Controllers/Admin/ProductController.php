<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductCategoryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type');
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $showTrashed = $request->boolean('trashed');

        $query = Product::with(['category', 'brand']);

        if ($showTrashed) {
            $query->onlyTrashed();
        }

        if (is_string($type) && ProductCategoryType::tryFrom(strtoupper($type))) {
            $enumType = ProductCategoryType::from(strtoupper($type));
            $query->whereHas('category', fn ($q) => $q->where('type', $enumType));
        }

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        $products = $query->orderBy('product_id')->paginate(15)->withQueryString();

        return view('admin.products.index', compact('products', 'type', 'search', 'showTrashed'));
    }

    public function create(): View
    {
        $categories = ProductCategory::orderBy('type')->orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('admin.products.create', compact('categories', 'brands'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $this->normalizePayload($request);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($data);

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Produk/Jasa \"{$product->name}\" berhasil ditambahkan.");
    }

    public function edit(Product $product): View
    {
        $categories = ProductCategory::orderBy('type')->orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories', 'brands'));
    }

    public function update(StoreProductRequest $request, Product $product): RedirectResponse
    {
        $data = $this->normalizePayload($request);
        $oldImage = $product->image;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($data);

        if ($request->hasFile('image') && $oldImage && str_starts_with($oldImage, 'products/')) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Produk/Jasa \"{$product->name}\" berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Produk/Jasa \"{$name}\" berhasil diarsipkan (Soft Delete).");
    }

    public function restore(int $productId): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($productId);
        $product->restore();

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Produk/Jasa \"{$product->name}\" berhasil dipulihkan.");
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizePayload(StoreProductRequest $request): array
    {
        $data = $request->safe()->except('image');
        $category = ProductCategory::findOrFail($data['product_category_id']);

        if ($category->isService()) {
            $data['selling_price'] = null;
            $data['stock_quantity'] = 0;
            $data['min_stock'] = 0;
        } else {
            $data['service_starting_price'] = null;
            $data['service_estimated_duration'] = null;
            $data['service_interval_days'] = null;
            $data['stock_quantity'] = (int) ($data['stock_quantity'] ?? 0);
            $data['min_stock'] = (int) ($data['min_stock'] ?? 0);
        }

        return $data;
    }
}
