<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use Illuminate\Contracts\View\View;

class TestimoniController extends Controller
{
    public function index(): View
    {
        $testimoni = Testimonial::with([
            'sale.customer',
            'sale.vehicle.vehicleModel.brand',
            'sale.items.product',
        ])
            ->latest('created_at')
            ->paginate(9);

        $averageRating = (float) (Testimonial::avg('rating') ?? 0);
        $totalCount = Testimonial::count();
        $ratingCounts = Testimonial::query()
            ->selectRaw('rating, count(*) as count')
            ->groupBy('rating')
            ->pluck('count', 'rating')
            ->all();

        return view('testimoni.index', compact('testimoni', 'averageRating', 'totalCount', 'ratingCounts'));
    }
}
