<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Electronics',
                'description' => 'Electronic devices and accessories.',
                'is_active' => true,
            ],
            [
                'name' => 'Furniture',
                'description' => 'Office and household furniture.',
                'is_active' => true,
            ],
            [
                'name' => 'Stationery',
                'description' => 'Office and school stationery.',
                'is_active' => true,
            ],
            [
                'name' => 'Computer Accessories',
                'description' => 'Computer peripherals and accessories.',
                'is_active' => true,
            ],
            [
                'name' => 'Cleaning Supplies',
                'description' => 'Cleaning materials and equipment.',
                'is_active' => true,
            ],
            [
                'name' => 'Building Materials',
                'description' => 'Construction and maintenance materials.',
                'is_active' => false,
            ],
        ];

        foreach ($categories as $data) {
            Category::withTrashed()->updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    ...$data,
                    'slug' => Str::slug($data['name']),
                    'deleted_at' => null,
                ]
            );
        }
    }
}
