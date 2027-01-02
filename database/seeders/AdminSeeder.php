<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $rawPhone = trim((string) env('ADMIN_PHONE', ''));
        $password = (string) env('ADMIN_PASSWORD', '');
        $name = trim((string) env('ADMIN_NAME', 'Admin PanganLestari')) ?: 'Admin PanganLestari';

        if ($rawPhone === '' || $password === '') {
            return;
        }

        $phone = app(AuthService::class)->normalizePhone($rawPhone);
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        User::updateOrCreate(
            ['phone' => $phone],
            [
                'role_id' => $adminRole->id,
                'name' => $name,
                'district' => 'Ujung Pandang',
                'password' => Hash::make($password),
            ]
        );
    }
}
