<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\SaleStatus;
use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory;

    protected $primaryKey = 'sale_id';

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => SaleStatus::Booking->value,
        'total_amount' => 0,
    ];

    protected $fillable = [
        'customer_id',
        'cashier_id',
        'vehicle_id',
        'status',
        'booking_date',
        'complaint',
        'total_amount',
        'service_started_at',
        'service_completed_at',
        'service_mileage',
        'next_service_estimate',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SaleStatus::class,
            'booking_date' => 'date',
            'total_amount' => 'decimal:2',
            'service_started_at' => 'datetime',
            'service_completed_at' => 'datetime',
            'service_mileage' => 'integer',
            'next_service_estimate' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id', 'user_id')->withTrashed();
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id', 'user_id')->withTrashed();
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id', 'vehicle_id')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class, 'sale_id', 'sale_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'sale_id', 'sale_id');
    }

    public function verifiedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'sale_id', 'sale_id')
            ->where('status', PaymentStatus::Verified);
    }

    public function testimonial(): HasOne
    {
        return $this->hasOne(Testimonial::class, 'sale_id', 'sale_id');
    }

    public function orderCode(): string
    {
        return '#SALE-'.$this->sale_id;
    }

    public function verifiedPaidAmount(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments
                ->where('status', PaymentStatus::Verified)
                ->sum('amount');
        }

        return (float) $this->verifiedPayments()->sum('amount');
    }

    public function remainingAmount(): float
    {
        return max(0.0, round((float) $this->total_amount - $this->verifiedPaidAmount(), 2));
    }

    public function isFullyPaid(): bool
    {
        return (float) $this->total_amount > 0 && $this->remainingAmount() <= 0.009;
    }

    public function hasVerifiedPayment(): bool
    {
        return $this->verifiedPaidAmount() > 0;
    }

    public function activePaymentsCount(): int
    {
        if ($this->relationLoaded('payments')) {
            return $this->payments
                ->where('status', '!=', PaymentStatus::Rejected)
                ->count();
        }

        return $this->payments()
            ->where('status', '!=', PaymentStatus::Rejected)
            ->count();
    }

    public function canReceiveTestimonial(): bool
    {
        return $this->status === SaleStatus::Completed && $this->testimonial === null;
    }
}
