<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TestimonialController extends Controller
{
    public function index(): View
    {
        $testimonials = Testimonial::with(['sale.customer', 'sale.vehicle.vehicleModel.brand', 'sale.items.product'])
            ->latest('created_at')
            ->paginate(15);

        return view('admin.testimonials.index', compact('testimonials'));
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();

        return redirect()
            ->route('admin.testimonials.index')
            ->with('success', 'Testimoni berhasil dihapus oleh Admin.');
    }
}
