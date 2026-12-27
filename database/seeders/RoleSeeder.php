<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'buyer',
                'can_place_order' => true,
                'can_manage_store' => false,
                'can_view_reports' => false,
                'can_moderate_reports' => false,
            ],
            [
                'name' => 'seller',
                'can_place_order' => false,
                'can_manage_store' => true,
                'can_view_reports' => false,
                'can_moderate_reports' => false,
            ],
            [
                'name' => 'admin',
                'can_place_order' => false,
                'can_manage_store' => false,
                'can_view_reports' => true,
                'can_moderate_reports' => true,
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}
