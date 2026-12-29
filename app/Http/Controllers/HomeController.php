<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featuredServices = Product::with(['category', 'brand'])
            ->services()
            ->orderBy('product_id')
            ->limit(4)
            ->get();

        $featuredGoods = Product::with(['category', 'brand'])
            ->goods()
            ->orderBy('product_id')
            ->limit(2)
            ->get();

        $featuredProducts = $featuredServices->concat($featuredGoods);

        $latestTestimoni = Testimonial::with([
            'sale.customer',
            'sale.vehicle.vehicleModel.brand',
            'sale.items.product',
        ])
            ->latest('created_at')
            ->limit(3)
            ->get();

        $stats = config('bengkel.stats');
        $whyUs = config('bengkel.why_us');
        $howItWorks = config('bengkel.how_it_works');

        $brands = Brand::whereNotNull('logo')->orderBy('brand_id')->get();

        return view('home', compact(
            'featuredProducts',
            'latestTestimoni',
            'stats',
            'whyUs',
            'howItWorks',
            'brands',
        ));
    }
}
