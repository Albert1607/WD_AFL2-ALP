<?php

namespace Database\Factories;

use App\Enums\BrandType;
use App\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Brand>
 */
class BrandFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'type' => fake()->randomElement(BrandType::cases()),
            'description' => fake()->sentence(),
            'logo' => null,
        ];
    }

    public function vehicle(): static
    {
        return $this->state(fn (): array => ['type' => BrandType::Vehicle]);
    }

    public function sparepart(): static
    {
        return $this->state(fn (): array => ['type' => BrandType::Sparepart]);
    }
}
