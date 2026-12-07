<?php

namespace Database\Factories;

use App\Models\KategoriLayanan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<KategoriLayanan>
 */
class KategoriLayananFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $namaKategori = fake()->unique()->words(2, true);

        return [
            'nama_kategori' => Str::title($namaKategori),
            'slug' => Str::slug($namaKategori),
            'deskripsi' => fake()->sentence(12),
        ];
    }
}
