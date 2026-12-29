<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductCategoryType;
use App\Models\ProductCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('slug') && $this->filled('name')) {
            $this->merge(['slug' => Str::slug((string) $this->input('name'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $productId = $this->route('product')?->product_id;
        $category = ProductCategory::find($this->integer('product_category_id'));
        $isGoods = $category?->type === ProductCategoryType::Goods;

        return [
            'product_category_id' => ['required', 'integer', 'exists:product_categories,product_category_id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,brand_id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:180', Rule::unique('products', 'slug')->ignore($productId, 'product_id')],
            'description' => ['required', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'service_starting_price' => [$isGoods ? 'nullable' : 'required', 'numeric', 'min:0'],
            'service_estimated_duration' => [$isGoods ? 'nullable' : 'required', 'string', 'max:100'],
            'service_interval_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'selling_price' => [$isGoods ? 'required' : 'nullable', 'numeric', 'min:0'],
            'stock_quantity' => [$isGoods ? 'required' : 'nullable', 'integer', 'min:0'],
            'min_stock' => [$isGoods ? 'required' : 'nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_category_id.required' => 'Kategori produk wajib dipilih.',
            'name.required' => 'Nama produk/jasa wajib diisi.',
            'slug.unique' => 'Slug URL sudah digunakan oleh produk/jasa lain.',
            'description.required' => 'Deskripsi wajib diisi.',
            'service_starting_price.required' => 'Harga mulai jasa wajib diisi untuk kategori SERVICE.',
            'service_estimated_duration.required' => 'Estimasi durasi wajib diisi untuk kategori SERVICE.',
            'selling_price.required' => 'Harga jual wajib diisi untuk kategori GOODS.',
            'stock_quantity.required' => 'Stok awal wajib diisi untuk kategori GOODS.',
            'min_stock.required' => 'Batas minimum stok wajib diisi untuk kategori GOODS.',
            'image.image' => 'File gambar harus berupa gambar (JPG, PNG, WEBP).',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
