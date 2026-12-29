<?php

namespace App\Models;

use App\Enums\ProductCategoryType;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'product_id';

    protected $fillable = [
        'product_category_id',
        'brand_id',
        'name',
        'slug',
        'description',
        'image',
        'service_starting_price',
        'service_estimated_duration',
        'service_interval_days',
        'stock_quantity',
        'min_stock',
        'selling_price',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_starting_price' => 'decimal:2',
            'service_interval_days' => 'integer',
            'stock_quantity' => 'integer',
            'min_stock' => 'integer',
            'selling_price' => 'decimal:2',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id', 'product_category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id', 'brand_id');
    }

    public function stockLogs(): HasMany
    {
        return $this->hasMany(StockLog::class, 'product_id', 'product_id');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class, 'product_id', 'product_id');
    }

    public function supplierProducts(): HasMany
    {
        return $this->hasMany(SupplierProduct::class, 'product_id', 'product_id');
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class, 'supplier_products', 'product_id', 'supplier_id')
            ->withPivot(['supplier_product_id', 'purchase_price', 'min_order']);
    }

    #[Scope]
    protected function services(Builder $query): Builder
    {
        return $query->whereHas('category', fn (Builder $q) => $q->where('type', ProductCategoryType::Service));
    }

    #[Scope]
    protected function goods(Builder $query): Builder
    {
        return $query->whereHas('category', fn (Builder $q) => $q->where('type', ProductCategoryType::Goods));
    }

    #[Scope]
    protected function lowStock(Builder $query): Builder
    {
        return $query->goods()->whereColumn('stock_quantity', '<=', 'min_stock');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function isService(): bool
    {
        return $this->category?->type === ProductCategoryType::Service;
    }

    public function isGoods(): bool
    {
        return $this->category?->type === ProductCategoryType::Goods;
    }

    public function effectivePrice(): float
    {
        if ($this->isGoods()) {
            return (float) ($this->selling_price ?? 0);
        }

        return (float) ($this->service_starting_price ?? $this->selling_price ?? 0);
    }

    public function priceFormatted(): string
    {
        return 'Rp '.number_format($this->effectivePrice(), 0, ',', '.');
    }

    public function imageUrl(): string
    {
        if ($this->image && (str_starts_with($this->image, 'products/') || str_starts_with($this->image, 'layanan/'))) {
            return asset('storage/'.$this->image);
        }

        $file = $this->image ?: 'layanan-default.jpg';

        return asset('images/layanan/'.rawurlencode($file));
    }
}
