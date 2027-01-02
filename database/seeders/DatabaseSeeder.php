<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $seeders = [
            RoleSeeder::class,
            CategorySeeder::class,
            AdminSeeder::class,
        ];

        if (app()->environment('local')) {
            $seeders[] = DemoSeeder::class;
        }

        $this->call($seeders);
    }
}
