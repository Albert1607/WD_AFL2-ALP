<?php

namespace App\Models;

use App\Enums\SaleStatus;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'vehicle_id';

    protected $fillable = [
        'user_id',
        'vehicle_model_id',
        'license_plate',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id')->withTrashed();
    }

    public function vehicleModel(): BelongsTo
    {
        return $this->belongsTo(VehicleModel::class, 'vehicle_model_id', 'vehicle_model_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'vehicle_id', 'vehicle_id');
    }

    public function completedSales(): HasMany
    {
        return $this->hasMany(Sale::class, 'vehicle_id', 'vehicle_id')
            ->where('status', SaleStatus::Completed);
    }

    public function displayLabel(): string
    {
        $model = $this->vehicleModel?->fullName() ?? 'Kendaraan';

        return "{$model} — {$this->license_plate}";
    }
}
