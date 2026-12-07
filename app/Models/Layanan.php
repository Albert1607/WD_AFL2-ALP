<?php

namespace App\Models;

use Database\Factories\LayananFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Layanan extends Model
{
    /** @use HasFactory<LayananFactory> */
    use HasFactory;

    protected $table = 'layanan';

    protected $fillable = [
        'kategori_id',
        'nama_layanan',
        'slug',
        'deskripsi',
        'harga_mulai',
        'estimasi_durasi',
        'gambar',
    ];

    protected $casts = [
        'harga_mulai' => 'decimal:2',
    ];

    /**
     * A service belongs to one category.
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriLayanan::class, 'kategori_id');
    }

    /**
     * A service has many testimonials.
     */
    public function testimoni(): HasMany
    {
        return $this->hasMany(Testimoni::class, 'layanan_id');
    }

    /**
     * Route model binding key.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Format harga_mulai as Indonesian Rupiah.
     */
    public function getHargaFormattedAttribute(): string
    {
        return 'Rp '.number_format((float) $this->harga_mulai, 0, ',', '.');
    }

    /**
     * Public URL of the service image stored on the public disk or in public/images/layanan.
     */
    public function getGambarUrlAttribute(): string
    {
        if ($this->gambar && str_starts_with($this->gambar, 'layanan/')) {
            return Storage::disk('public')->url($this->gambar);
        }

        $file = $this->gambar ?: 'layanan-default.jpg';

        return asset('images/layanan/'.rawurlencode($file));
    }
}
