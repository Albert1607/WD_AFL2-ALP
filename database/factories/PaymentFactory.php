<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sale_id' => Sale::factory(),
            'verified_by' => null,
            'type' => PaymentType::Deposit,
            'method' => PaymentMethod::NonCash,
            'amount' => 150000,
            'payment_proof' => null,
            'status' => PaymentStatus::Pending,
            'notes' => null,
            'verified_at' => null,
            'created_at' => now(),
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (): array => [
            'verified_by' => User::factory()->admin(),
            'status' => PaymentStatus::Verified,
            'verified_at' => now(),
        ]);
    }
}
