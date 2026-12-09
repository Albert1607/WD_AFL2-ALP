<?php

namespace App\Http\Controllers;

use App\Models\KategoriLayanan;
use App\Models\Layanan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LayananController extends Controller
{
    /**
     * Display paginated services, optionally filtered by category slug and search term.
     */
    public function index(Request $request): View
    {
        $rawKategori = $request->query('kategori');
        $kategoriSlug = is_string($rawKategori) ? trim($rawKategori) : null;

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $categories = KategoriLayanan::withCount('layanan')->get();

        $activeKategori = $kategoriSlug
            ? $categories->firstWhere('slug', $kategoriSlug)
            : null;

        $layananQuery = Layanan::with('kategori')
            ->orderBy('id');

        if ($activeKategori) {
            $layananQuery->whereBelongsTo($activeKategori, 'kategori');
        }

        $layanan = $layananQuery->search($search)->paginate(6)->withQueryString();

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
        $this->prepareLayananInput($request);

        $data = $request->validate([
            'kategori_id' => 'required|integer|exists:kategori_layanan,id',
            'nama_layanan' => 'required|string|min:3|max:255',
            'slug' => 'required|string|max:255|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/|unique:layanan,slug',
            'deskripsi' => 'required|string|min:10|max:5000',
            'harga_mulai' => 'required|numeric|min:0|max:99999999.99',
            'estimasi_durasi' => 'required|string|min:2|max:100',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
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
        $this->prepareLayananInput($request);

        $data = $request->validate([
            'kategori_id' => 'required|integer|exists:kategori_layanan,id',
            'nama_layanan' => 'required|string|min:3|max:255',
            'slug' => 'required|string|max:255|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/|unique:layanan,slug,'.$layanan->id,
            'deskripsi' => 'required|string|min:10|max:5000',
            'harga_mulai' => 'required|numeric|min:0|max:99999999.99',
            'estimasi_durasi' => 'required|string|min:2|max:100',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], $this->layananValidationMessages());

        unset($data['gambar']);

        if ($request->hasFile('gambar')) {
            if ($layanan->gambar && str_starts_with($layanan->gambar, 'layanan/')) {
                Storage::disk('public')->delete($layanan->gambar);
            }

            $data['gambar'] = $request->file('gambar')->store('layanan', 'public');
        }

        $layanan->update($data);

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

        if ($layanan->gambar && str_starts_with($layanan->gambar, 'layanan/')) {
            Storage::disk('public')->delete($layanan->gambar);
        }

        $layanan->delete();

        return redirect()
            ->route('layanan.index')
            ->with('success', "Layanan \"{$namaLayanan}\" berhasil dihapus.");
    }

    /**
     * Trim string inputs and auto-generate the slug from nama_layanan when omitted.
     */
    private function prepareLayananInput(Request $request): void
    {
        $namaLayanan = $request->filled('nama_layanan')
            ? $request->string('nama_layanan')->trim()->toString()
            : $request->input('nama_layanan');

        $slug = $request->filled('slug')
            ? $request->string('slug')->trim()->toString()
            : ($request->filled('nama_layanan') ? Str::slug((string) $namaLayanan) : '');

        $request->merge([
            'nama_layanan' => $namaLayanan,
            'slug' => $slug,
            'estimasi_durasi' => $request->filled('estimasi_durasi')
                ? $request->string('estimasi_durasi')->trim()->toString()
                : $request->input('estimasi_durasi'),
            'deskripsi' => $request->filled('deskripsi')
                ? $request->string('deskripsi')->trim()->toString()
                : $request->input('deskripsi'),
        ]);
    }

    /**
     * Custom validation messages for creating and updating a service.
     *
     * @return array<string, string>
     */
    private function layananValidationMessages(): array
    {
        return [
            'kategori_id.required' => 'Kategori layanan wajib dipilih.',
            'kategori_id.exists' => 'Kategori layanan yang dipilih tidak valid.',
            'nama_layanan.required' => 'Nama layanan wajib diisi.',
            'nama_layanan.min' => 'Nama layanan minimal 3 karakter.',
            'nama_layanan.max' => 'Nama layanan maksimal 255 karakter.',
            'slug.required' => 'Slug layanan wajib diisi.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            'slug.unique' => 'Slug layanan sudah digunakan. Gunakan nama atau slug lain.',
            'deskripsi.required' => 'Deskripsi layanan wajib diisi.',
            'deskripsi.min' => 'Deskripsi layanan minimal 10 karakter.',
            'deskripsi.max' => 'Deskripsi layanan maksimal 5000 karakter.',
            'harga_mulai.required' => 'Harga mulai wajib diisi.',
            'harga_mulai.numeric' => 'Harga mulai harus berupa angka.',
            'harga_mulai.min' => 'Harga mulai tidak boleh kurang dari 0.',
            'harga_mulai.max' => 'Harga mulai maksimal Rp 99.999.999,99.',
            'estimasi_durasi.required' => 'Estimasi durasi wajib diisi.',
            'estimasi_durasi.min' => 'Estimasi durasi minimal 2 karakter.',
            'estimasi_durasi.max' => 'Estimasi durasi maksimal 100 karakter.',
            'gambar.image' => 'File yang diunggah harus berupa gambar.',
            'gambar.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
