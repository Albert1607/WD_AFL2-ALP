<?php

namespace App\Models;

use App\Enums\BrandType;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    protected $primaryKey = 'brand_id';

    protected $fillable = [
        'name',
        'type',
        'description',
        'logo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BrandType::class,
        ];
    }

    public function vehicleModels(): HasMany
    {
        return $this->hasMany(VehicleModel::class, 'brand_id', 'brand_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'brand_id', 'brand_id');
    }

    /**
     * Resolve public URL for either uploaded storage logos or static seeded brand logos.
     */
    public function logoUrl(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        if (str_starts_with($this->logo, 'brands/')) {
            return asset('storage/'.$this->logo);
        }

        return asset('images/logo-brand/'.rawurlencode($this->logo));
    }
}
