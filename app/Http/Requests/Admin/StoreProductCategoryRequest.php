<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductCategoryType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreProductCategoryRequest extends FormRequest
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
        $categoryId = $this->route('category')?->product_category_id;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('product_categories', 'name')->ignore($categoryId, 'product_category_id')],
            'slug' => ['required', 'string', 'max:120', Rule::unique('product_categories', 'slug')->ignore($categoryId, 'product_category_id')],
            'description' => ['nullable', 'string', 'max:1000'],
            'type' => ['required', Rule::enum(ProductCategoryType::class)],
        ];
    }
}
