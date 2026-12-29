<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'product_category_id' => ProductCategory::factory()->service(),
            'brand_id' => null,
            'name' => ucwords($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'description' => fake()->paragraph(),
            'image' => null,
            'service_starting_price' => fake()->randomElement([150000, 250000, 350000, 500000]),
            'service_estimated_duration' => fake()->randomElement(['30–45 menit', '60–90 menit', '2–3 jam']),
            'service_interval_days' => fake()->randomElement([90, 120, 180]),
            'stock_quantity' => 0,
            'min_stock' => 0,
            'selling_price' => null,
        ];
    }

    public function service(): static
    {
        return $this->state(fn (): array => [
            'product_category_id' => ProductCategory::factory()->service(),
            'brand_id' => null,
            'service_starting_price' => 250000,
            'service_estimated_duration' => '60 menit',
            'service_interval_days' => 90,
            'stock_quantity' => 0,
            'min_stock' => 0,
            'selling_price' => null,
        ]);
    }

    public function goods(): static
    {
        return $this->state(fn (): array => [
            'product_category_id' => ProductCategory::factory()->goods(),
            'brand_id' => Brand::factory()->sparepart(),
            'service_starting_price' => null,
            'service_estimated_duration' => null,
            'service_interval_days' => null,
            'stock_quantity' => 20,
            'min_stock' => 5,
            'selling_price' => fake()->randomElement([75000, 150000, 320000, 450000]),
        ]);
    }
}
