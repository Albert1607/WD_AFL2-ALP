<?php

namespace Database\Factories;

use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => User::factory()->customer(),
            'cashier_id' => null,
            'vehicle_id' => Vehicle::factory(),
            'status' => SaleStatus::Booking,
            'booking_date' => now()->addDays(2)->toDateString(),
            'complaint' => fake()->sentence(),
            'total_amount' => 350000,
            'service_started_at' => null,
            'service_completed_at' => null,
            'service_mileage' => null,
            'next_service_estimate' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'cashier_id' => User::factory()->admin(),
            'status' => SaleStatus::Completed,
            'service_started_at' => now()->subHours(2),
            'service_completed_at' => now(),
            'service_mileage' => fake()->numberBetween(20000, 120000),
            'next_service_estimate' => now()->addDays(90)->toDateString(),
        ]);
    }
}
