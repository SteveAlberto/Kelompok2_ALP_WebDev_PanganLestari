<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Tomat & Cabai', 'slug' => 'tomat-cabai'],
            ['name' => 'Sayur Daun', 'slug' => 'sayur-daun'],
            ['name' => 'Umbi & Bumbu', 'slug' => 'umbi-bumbu'],
            ['name' => 'Buah', 'slug' => 'buah'],
            ['name' => 'Paket Hemat', 'slug' => 'paket-hemat'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
