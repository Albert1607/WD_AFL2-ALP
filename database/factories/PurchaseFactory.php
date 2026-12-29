<?php

namespace Database\Factories;

use App\Enums\PurchaseDeliveryStatus;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'supplier_id' => Supplier::factory(),
            'total_amount' => 1500000,
            'total_paid' => 500000,
            'delivery_status' => PurchaseDeliveryStatus::Queued,
        ];
    }
}
