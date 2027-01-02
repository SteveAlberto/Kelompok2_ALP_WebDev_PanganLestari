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
        $rawPhone = trim((string) config('admin.phone', ''));
        $password = (string) config('admin.password', '');
        $name = trim((string) config('admin.name', 'Admin PanganLestari')) ?: 'Admin PanganLestari';

        if ($rawPhone === '' || $password === '') {
            $this->command?->warn('AdminSeeder dilewati: ADMIN_PHONE atau ADMIN_PASSWORD belum dikonfigurasi di .env.');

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
