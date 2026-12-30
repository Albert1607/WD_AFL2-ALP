<?php

namespace Database\Factories;

use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Customer,
            'customer_type' => CustomerType::Personal,
            'name' => fake()->name(),
            'company_name' => null,
            'company_address' => null,
            'company_pic_name' => null,
            'company_npwp' => null,
            'phone_number' => '08'.fake()->numerify('##########'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Admin,
            'customer_type' => CustomerType::Personal,
        ]);
    }

    public function customer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Customer,
            'customer_type' => CustomerType::Personal,
        ]);
    }

    public function mitra(): static
    {
        $company = fake()->company();

        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Customer,
            'customer_type' => CustomerType::Mitra,
            'name' => $company,
            'company_name' => $company,
            'company_address' => fake()->address(),
            'company_pic_name' => fake()->name().' (Akuntan)',
            'company_npwp' => '01.'.fake()->numerify('###.###.#-###.000'),
        ]);
    }

    public function walkIn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email' => null,
            'role' => UserRole::Customer,
            'customer_type' => CustomerType::Personal,
        ]);
    }
}
