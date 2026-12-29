<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\Testimonial;
use App\Rules\TurnstileToken;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TestimonialController extends Controller
{
    public function create(Sale $sale): View
    {
        Gate::authorize('submitTestimonial', $sale);

        $sale->load(['vehicle.vehicleModel.brand', 'items.product']);

        return view('portal.testimonials.create', compact('sale'));
    }

    public function store(Request $request, Sale $sale): RedirectResponse
    {
        Gate::authorize('submitTestimonial', $sale);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
            'is_anonymous' => ['nullable', 'boolean'],
            'cf-turnstile-response' => [new TurnstileToken],
        ], [
            'rating.required' => 'Rating bintang wajib dipilih.',
            'rating.between' => 'Rating harus antara 1 sampai 5 bintang.',
            'comment.max' => 'Ulasan maksimal 500 karakter.',
        ]);

        Testimonial::create([
            'sale_id' => $sale->sale_id,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'is_anonymous' => $request->boolean('is_anonymous'),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('portal.orders.show', $sale)
            ->with('success', 'Terima kasih! Testimoni terverifikasi Anda telah berhasil disimpan.');
    }
}
