<?php

namespace App\Models;

use Database\Factories\LayananFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * Filter services matching a search term across name, description, or category name.
     *
     * @param  Builder<Layanan>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $pattern = "%{$term}%";

        $query->where(function (Builder $subQuery) use ($pattern): void {
            $subQuery->whereLike('nama_layanan', $pattern)
                ->orWhereLike('deskripsi', $pattern)
                ->orWhereHas('kategori', function (Builder $kategoriQuery) use ($pattern): void {
                    $kategoriQuery->whereLike('nama_kategori', $pattern);
                });
        });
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
    public function hargaFormatted(): string
    {
        return 'Rp '.number_format((float) $this->harga_mulai, 0, ',', '.');
    }

    /**
     * Public URL of the service image stored on the public disk or in public/images/layanan.
     */
    public function gambarUrl(): string
    {
        if ($this->gambar && str_starts_with($this->gambar, 'layanan/')) {
            return asset('storage/'.$this->gambar);
        }

        $file = $this->gambar ?: 'layanan-default.jpg';

        return asset('images/layanan/'.rawurlencode($file));
    }
}
