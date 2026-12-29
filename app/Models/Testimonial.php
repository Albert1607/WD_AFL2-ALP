<?php

namespace App\Models;

use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $primaryKey = 'testimonial_id';

    protected $fillable = [
        'sale_id',
        'is_anonymous',
        'comment',
        'rating',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'rating' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'sale_id');
    }

    public function displayAuthorName(): string
    {
        if ($this->is_anonymous) {
            return 'Pelanggan Terverifikasi (Anonim)';
        }

        return $this->sale?->customer?->name ?? 'Pelanggan Terverifikasi';
    }

    public function displayVehicleName(): string
    {
        return $this->sale?->vehicle?->vehicleModel?->fullName() ?? 'Pelanggan KPM';
    }

    public function displayPrimaryItemName(): ?string
    {
        return $this->sale?->items?->first()?->product?->name;
    }
}
