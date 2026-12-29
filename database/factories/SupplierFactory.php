<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'phone_number' => '08'.fake()->numerify('##########'),
            'address' => fake()->address(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
