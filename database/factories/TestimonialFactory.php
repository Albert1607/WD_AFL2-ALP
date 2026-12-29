<?php

namespace Database\Factories;

use App\Models\Sale;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sale_id' => Sale::factory()->completed(),
            'is_anonymous' => false,
            'comment' => fake()->sentence(15),
            'rating' => fake()->numberBetween(4, 5),
            'created_at' => now(),
        ];
    }
}
