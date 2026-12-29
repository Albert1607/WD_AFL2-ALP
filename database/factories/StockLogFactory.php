<?php

namespace Database\Factories;

use App\Enums\StockLogChangeType;
use App\Models\Product;
use App\Models\StockLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockLog>
 */
class StockLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $before = fake()->numberBetween(10, 40);

        return [
            'product_id' => Product::factory()->goods(),
            'user_id' => User::factory()->admin(),
            'change_type' => StockLogChangeType::Opname,
            'stock_before' => $before,
            'stock_after' => $before + 5,
            'notes' => fake()->sentence(),
            'created_at' => now(),
        ];
    }
}
