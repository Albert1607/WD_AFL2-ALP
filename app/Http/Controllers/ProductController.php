<?php

namespace App\Http\Controllers;

use App\Enums\ProductCategoryType;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Testimonial;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $rawType = $request->query('type');
        $activeType = is_string($rawType) ? ProductCategoryType::tryFrom(strtoupper($rawType)) : null;

        $kategoriSlug = $request->query('kategori');
        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $categoriesQuery = ProductCategory::withCount('products')->orderBy('product_category_id');
        if ($activeType) {
            $categoriesQuery->where('type', $activeType);
        }
        $categories = $categoriesQuery->get();

        $activeCategory = is_string($kategoriSlug)
            ? ProductCategory::where('slug', $kategoriSlug)->first()
            : null;

        $productsQuery = Product::with(['category', 'brand']);

        if ($activeType) {
            $productsQuery->whereHas('category', fn ($q) => $q->where('type', $activeType));
        }

        if ($activeCategory) {
            $productsQuery->whereBelongsTo($activeCategory, 'category');
        }

        if ($search !== '') {
            $productsQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $products = $productsQuery
            ->orderBy('product_id')
            ->paginate(6)
            ->withQueryString();

        return view('products.index', compact(
            'categories',
            'products',
            'activeCategory',
            'activeType',
            'search',
        ));
    }

    public function show(Product $product, WhatsAppLinkBuilder $whatsApp): View
    {
        $product->load(['category', 'brand']);

        $relatedProducts = Product::with(['category', 'brand'])
            ->where('product_category_id', $product->product_category_id)
            ->where('product_id', '!=', $product->product_id)
            ->orderBy('product_id')
            ->limit(3)
            ->get();

        $testimonials = Testimonial::with(['sale.customer', 'sale.vehicle.vehicleModel.brand', 'sale.items.product'])
            ->whereHas('sale.items', fn ($q) => $q->where('product_id', $product->product_id))
            ->latest('created_at')
            ->limit(6)
            ->get();

        $waUrl = $whatsApp->productInquiry($product);

        return view('products.show', compact('product', 'relatedProducts', 'testimonials', 'waUrl'));
    }

    public function serveStorageImage(string $folder, string $filename): StreamedResponse
    {
        if (! in_array($folder, ['products', 'brands', 'layanan'], true)) {
            abort(404);
        }

        if (str_contains($filename, '..') || str_starts_with($filename, '.') || str_contains($filename, '/')) {
            abort(404);
        }

        $path = "{$folder}/{$filename}";

        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
