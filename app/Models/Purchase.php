<?php

namespace App\Models;

use App\Enums\PurchaseDeliveryStatus;
use Database\Factories\PurchaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory;

    protected $primaryKey = 'purchase_id';

    /** @var array<string, mixed> */
    protected $attributes = [
        'total_amount' => 0,
        'total_paid' => 0,
        'delivery_status' => PurchaseDeliveryStatus::Queued->value,
    ];

    protected $fillable = [
        'user_id',
        'supplier_id',
        'total_amount',
        'total_paid',
        'delivery_status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'delivery_status' => PurchaseDeliveryStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id')->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class, 'purchase_id', 'purchase_id');
    }

    public function poCode(): string
    {
        return '#PO-'.$this->purchase_id;
    }

    public function remainingBalance(): float
    {
        return max(0.0, round((float) $this->total_amount - (float) $this->total_paid, 2));
    }
}
