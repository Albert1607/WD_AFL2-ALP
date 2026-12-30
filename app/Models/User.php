<?php

namespace App\Models;

use App\Enums\CustomerType;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $primaryKey = 'user_id';

    /** @var array<string, mixed> */
    protected $attributes = [
        'role' => UserRole::Customer->value,
        'customer_type' => CustomerType::Personal->value,
    ];

    protected $fillable = [
        'username',
        'email',
        'google_id',
        'password',
        'name',
        'company_name',
        'company_address',
        'company_pic_name',
        'company_npwp',
        'phone_number',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'customer_type' => CustomerType::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isCustomer(): bool
    {
        return $this->role === UserRole::Customer;
    }

    public function isMitra(): bool
    {
        return $this->isCustomer() && $this->customer_type === CustomerType::Mitra;
    }

    public function isPersonalCustomer(): bool
    {
        return $this->isCustomer() && $this->customer_type === CustomerType::Personal;
    }

    public function portalLayout(): string
    {
        return $this->isMitra() ? 'layouts.portal' : 'layouts.client';
    }

    public function displayCompanyOrName(): string
    {
        if ($this->isMitra() && $this->company_name) {
            return $this->company_name;
        }

        return $this->name;
    }

    #[Scope]
    protected function customers(Builder $query): Builder
    {
        return $query->where('role', UserRole::Customer);
    }

    #[Scope]
    protected function mitras(Builder $query): Builder
    {
        return $query->where('role', UserRole::Customer)->where('customer_type', CustomerType::Mitra);
    }

    #[Scope]
    protected function admins(Builder $query): Builder
    {
        return $query->where('role', UserRole::Admin);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'user_id', 'user_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'customer_id', 'user_id');
    }

    public function cashierSales(): HasMany
    {
        return $this->hasMany(Sale::class, 'cashier_id', 'user_id');
    }

    public function verifiedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'verified_by', 'user_id');
    }

    public function stockLogs(): HasMany
    {
        return $this->hasMany(StockLog::class, 'user_id', 'user_id');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'user_id', 'user_id');
    }
}
