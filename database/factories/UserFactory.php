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
        $buyerRole = Role::firstOrCreate(
            ['name' => 'buyer'],
            [
                'can_place_order' => true,
                'can_manage_store' => false,
                'can_view_reports' => false,
                'can_moderate_reports' => false,
            ]
        );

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
            'role_id' => Role::firstOrCreate(
                ['name' => 'seller'],
                [
                    'can_place_order' => false,
                    'can_manage_store' => true,
                    'can_view_reports' => false,
                    'can_moderate_reports' => false,
                ]
            )->id,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(
                ['name' => 'admin'],
                [
                    'can_place_order' => false,
                    'can_manage_store' => false,
                    'can_view_reports' => true,
                    'can_moderate_reports' => true,
                ]
            )->id,
        ]);
    }
}
