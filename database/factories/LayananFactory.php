<?php

namespace Database\Factories;

use App\Models\KategoriLayanan;
use App\Models\Layanan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Layanan>
 */
class LayananFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $namaLayanan = Str::title(fake()->unique()->words(3, true));

        return [
            'kategori_id' => KategoriLayanan::factory(),
            'nama_layanan' => $namaLayanan,
            'slug' => Str::slug($namaLayanan),
            'deskripsi' => fake()->paragraph(),
            'harga_mulai' => fake()->numberBetween(100000, 1500000),
            'estimasi_durasi' => '60–90 menit',
            'gambar' => 'layanan-default.jpg',
        ];
    }
}
