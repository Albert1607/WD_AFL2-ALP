<?php

namespace App\Models;

use App\Enums\StockLogChangeType;
use Database\Factories\StockLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLog extends Model
{
    /** @use HasFactory<StockLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $primaryKey = 'stock_log_id';

    protected $fillable = [
        'product_id',
        'user_id',
        'change_type',
        'stock_before',
        'stock_after',
        'notes',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'change_type' => StockLogChangeType::class,
            'stock_before' => 'integer',
            'stock_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id')->withTrashed();
    }

    public function delta(): int
    {
        return $this->stock_after - $this->stock_before;
    }
}
