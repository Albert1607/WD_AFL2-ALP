<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'vehicle_model_id' => VehicleModel::factory(),
            'license_plate' => strtoupper(fake()->randomElement(['W', 'L', 'B', 'N']).' '.fake()->unique()->numerify('####').' '.fake()->lexify('??')),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
