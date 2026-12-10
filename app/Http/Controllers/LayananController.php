<?php

namespace App\Http\Controllers;

use App\Models\KategoriLayanan;
use App\Models\Layanan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LayananController extends Controller
{
    /**
     * Display paginated services, optionally filtered by category slug and search term.
     */
    public function index(Request $request): View
    {
        $kategoriSlug = $request->query('kategori');

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $categories = KategoriLayanan::withCount('layanan')->get();

        $activeKategori = is_string($kategoriSlug)
            ? $categories->firstWhere('slug', $kategoriSlug)
            : null;

        $layanan = Layanan::with('kategori')
            ->where('nama_layanan', 'like', "%{$search}%");

        if ($activeKategori) {
            $layanan->whereBelongsTo($activeKategori, 'kategori');
        }

        $layanan = $layanan->latest('id')->paginate(6)->withQueryString();

        return view('layanan.index', compact('categories', 'layanan', 'activeKategori', 'search'));
    }

    /**
     * Show the form for creating a new service (admin only).
     */
    public function create(): View
    {
        $categories = KategoriLayanan::orderBy('nama_kategori')->get();

        return view('layanan.create', compact('categories'));
    }

    /**
     * Store a newly created service in storage (admin only).
     */
    public function store(Request $request): RedirectResponse
    {
        if (! $request->filled('slug') && $request->filled('nama_layanan')) {
            $request->merge(['slug' => Str::slug((string) $request->input('nama_layanan'))]);
        }

        $data = $request->validate([
            'kategori_id' => 'required|exists:kategori_layanan,id',
            'nama_layanan' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:layanan,slug',
            'deskripsi' => 'required|string',
            'harga_mulai' => 'required|numeric|min:0',
            'estimasi_durasi' => 'required|string|max:100',
            'gambar' => 'nullable|image|max:200',
        ], $this->layananValidationMessages());

        unset($data['gambar']);

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('layanan', 'public');
        }

        $layanan = Layanan::create($data);

        return redirect()
            ->route('layanan.show', $layanan)
            ->with('success', 'Layanan baru berhasil ditambahkan.');
    }

    /**
     * Display a single service with its testimonials and related services.
     */
    public function show(string $slug): View
    {
        $layanan = Layanan::with(['kategori', 'testimoni'])
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedLayanan = Layanan::with('kategori')
            ->where('kategori_id', $layanan->kategori_id)
            ->where('id', '!=', $layanan->id)
            ->limit(3)
            ->get();

        return view('layanan.show', compact('layanan', 'relatedLayanan'));
    }

    /**
     * Show the form for editing the specified service (admin only).
     */
    public function edit(Layanan $layanan): View
    {
        $categories = KategoriLayanan::orderBy('nama_kategori')->get();

        return view('layanan.edit', compact('layanan', 'categories'));
    }

    /**
     * Update the specified service in storage (admin only).
     */
    public function update(Request $request, Layanan $layanan): RedirectResponse
    {
        if (! $request->filled('slug') && $request->filled('nama_layanan')) {
            $request->merge(['slug' => Str::slug((string) $request->input('nama_layanan'))]);
        }

        $data = $request->validate([
            'kategori_id' => 'required|exists:kategori_layanan,id',
            'nama_layanan' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:layanan,slug,'.$layanan->id,
            'deskripsi' => 'required|string',
            'harga_mulai' => 'required|numeric|min:0',
            'estimasi_durasi' => 'required|string|max:100',
            'gambar' => 'nullable|image|max:200',
        ], $this->layananValidationMessages());

        $old = $layanan->gambar;

        unset($data['gambar']);

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('layanan', 'public');
        }

        $layanan->update($data);

        if ($request->hasFile('gambar') && $old) {
            Storage::disk('public')->delete($old);
        }

        return redirect()
            ->route('layanan.show', $layanan)
            ->with('success', 'Layanan berhasil diperbarui.');
    }

    /**
     * Remove the specified service from storage (admin only).
     */
    public function destroy(Layanan $layanan): RedirectResponse
    {
        $namaLayanan = $layanan->nama_layanan;

        if ($layanan->gambar) {
            Storage::disk('public')->delete($layanan->gambar);
        }

        $layanan->delete();

        return redirect()
            ->route('layanan.index')
            ->with('success', "Layanan \"{$namaLayanan}\" berhasil dihapus.");
    }

    /**
     * Serve an uploaded service image from the public disk when no storage symlink is present.
     */
    public function image(string $filename): StreamedResponse
    {
        if (str_contains($filename, '..') || str_starts_with($filename, '.')) {
            abort(404);
        }

        $path = 'layanan/'.$filename;

        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }


    private function layananValidationMessages(): array
    {
        return [
            'kategori_id.required' => 'Kategori layanan wajib dipilih.',
            'kategori_id.exists' => 'Kategori layanan yang dipilih tidak valid.',
            'nama_layanan.required' => 'Nama layanan wajib diisi.',
            'nama_layanan.string' => 'Nama layanan harus berupa teks.',
            'nama_layanan.max' => 'Nama layanan maksimal 255 karakter.',
            'slug.required' => 'Slug URL wajib diisi.',
            'slug.string' => 'Slug URL harus berupa teks.',
            'slug.max' => 'Slug URL maksimal 255 karakter.',
            'slug.unique' => 'Slug URL sudah digunakan oleh layanan lain.',
            'deskripsi.required' => 'Deskripsi layanan wajib diisi.',
            'deskripsi.string' => 'Deskripsi layanan harus berupa teks.',
            'harga_mulai.required' => 'Harga mulai wajib diisi.',
            'harga_mulai.numeric' => 'Harga mulai harus berupa angka.',
            'harga_mulai.min' => 'Harga mulai tidak boleh kurang dari 0.',
            'estimasi_durasi.required' => 'Estimasi durasi wajib diisi.',
            'estimasi_durasi.string' => 'Estimasi durasi harus berupa teks.',
            'estimasi_durasi.max' => 'Estimasi durasi maksimal 100 karakter.',
            'gambar.image' => 'Foto layanan harus berupa file gambar (JPG, PNG, WEBP, dll.).',
            'gambar.max' => 'Ukuran foto layanan maksimal 200 KB.',
        ];
    }
}
