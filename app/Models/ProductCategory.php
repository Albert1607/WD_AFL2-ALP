<?php

namespace App\Models;

use App\Enums\ProductCategoryType;
use Database\Factories\ProductCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    /** @use HasFactory<ProductCategoryFactory> */
    use HasFactory;

    protected $primaryKey = 'product_category_id';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'type',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProductCategoryType::class,
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'product_category_id', 'product_category_id');
    }

    public function isService(): bool
    {
        return $this->type === ProductCategoryType::Service;
    }

    public function isGoods(): bool
    {
        return $this->type === ProductCategoryType::Goods;
    }
}
