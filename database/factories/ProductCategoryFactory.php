<?php

namespace Database\Factories;

use App\Enums\ProductCategoryType;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductCategory>
 */
class ProductCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'description' => fake()->sentence(),
            'type' => ProductCategoryType::Service,
        ];
    }

    public function service(): static
    {
        return $this->state(fn (): array => ['type' => ProductCategoryType::Service]);
    }

    public function goods(): static
    {
        return $this->state(fn (): array => ['type' => ProductCategoryType::Goods]);
    }
}
