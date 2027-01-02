<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $buyerRole = Role::firstOrCreate(['name' => 'buyer']);

        return [
            'role_id' => $buyerRole->id,
            'name' => fake()->name(),
            'phone' => '628' . fake()->unique()->numerify('##########'),
            'district' => 'Panakkukang',
            'password' => static::$password ??= Hash::make('password123'),
            'remember_token' => Str::random(10),
        ];
    }

    public function seller(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['name' => 'seller'])->id,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['name' => 'admin'])->id,
        ]);
    }
}
