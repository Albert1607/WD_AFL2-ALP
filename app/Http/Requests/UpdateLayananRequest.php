<?php

namespace App\Http\Requests;

use App\Models\Layanan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateLayananRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $namaLayanan = $this->filled('nama_layanan')
            ? $this->string('nama_layanan')->trim()->toString()
            : $this->input('nama_layanan');

        $slug = $this->filled('slug')
            ? $this->string('slug')->trim()->toString()
            : ($this->filled('nama_layanan') ? Str::slug((string) $namaLayanan) : '');

        $this->merge([
            'nama_layanan' => $namaLayanan,
            'slug' => $slug,
            'estimasi_durasi' => $this->filled('estimasi_durasi')
                ? $this->string('estimasi_durasi')->trim()->toString()
                : $this->input('estimasi_durasi'),
            'deskripsi' => $this->filled('deskripsi')
                ? $this->string('deskripsi')->trim()->toString()
                : $this->input('deskripsi'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Layanan|null $layanan */
        $layanan = $this->route('layanan');

        return [
            'kategori_id' => ['required', 'integer', 'exists:kategori_layanan,id'],
            'nama_layanan' => ['required', 'string', 'min:3', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('layanan', 'slug')->ignore($layanan?->id),
            ],
            'deskripsi' => ['required', 'string', 'min:10', 'max:5000'],
            'harga_mulai' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'estimasi_durasi' => ['required', 'string', 'min:2', 'max:100'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Get custom validation messages for updating a service.
     *
     * @return array<string, string>
     */
    public function messages(): array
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
