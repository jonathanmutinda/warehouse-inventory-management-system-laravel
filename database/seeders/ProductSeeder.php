<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'category' => 'Electronics',
                'unit' => 'Piece',
                'name' => 'Desktop Computer',
                'sku' => 'ELEC-001',
                'barcode' => '100000000001',
                'description' => 'Standard office desktop computer.',
                'purchase_price' => 45000,
                'selling_price' => 52000,
                'reorder_level' => 5,
                'is_active' => true,
            ],
            [
                'category' => 'Electronics',
                'unit' => 'Piece',
                'name' => 'HP Laser Printer',
                'sku' => 'ELEC-002',
                'barcode' => '100000000002',
                'description' => 'Monochrome laser printer.',
                'purchase_price' => 18000,
                'selling_price' => 22000,
                'reorder_level' => 3,
                'is_active' => true,
            ],
            [
                'category' => 'Computer Accessories',
                'unit' => 'Piece',
                'name' => 'Wireless Mouse',
                'sku' => 'ACC-001',
                'barcode' => '100000000003',
                'description' => 'USB wireless optical mouse.',
                'purchase_price' => 650,
                'selling_price' => 950,
                'reorder_level' => 10,
                'is_active' => true,
            ],
            [
                'category' => 'Computer Accessories',
                'unit' => 'Piece',
                'name' => 'USB Keyboard',
                'sku' => 'ACC-002',
                'barcode' => '100000000004',
                'description' => 'Standard USB computer keyboard.',
                'purchase_price' => 900,
                'selling_price' => 1300,
                'reorder_level' => 10,
                'is_active' => true,
            ],
            [
                'category' => 'Furniture',
                'unit' => 'Piece',
                'name' => 'Office Desk',
                'sku' => 'FUR-001',
                'barcode' => '100000000005',
                'description' => 'Wooden office workstation desk.',
                'purchase_price' => 8500,
                'selling_price' => 11000,
                'reorder_level' => 2,
                'is_active' => true,
            ],
            [
                'category' => 'Furniture',
                'unit' => 'Piece',
                'name' => 'Office Chair',
                'sku' => 'FUR-002',
                'barcode' => '100000000006',
                'description' => 'Adjustable office chair.',
                'purchase_price' => 5500,
                'selling_price' => 7500,
                'reorder_level' => 3,
                'is_active' => true,
            ],
            [
                'category' => 'Stationery',
                'unit' => 'Pack',
                'name' => 'A4 Printing Paper',
                'sku' => 'STAT-001',
                'barcode' => '100000000007',
                'description' => 'A4 white printing paper, 500 sheets.',
                'purchase_price' => 650,
                'selling_price' => 850,
                'reorder_level' => 20,
                'is_active' => true,
            ],
            [
                'category' => 'Stationery',
                'unit' => 'Box',
                'name' => 'Blue Ballpoint Pens',
                'sku' => 'STAT-002',
                'barcode' => '100000000008',
                'description' => 'Box of blue ballpoint pens.',
                'purchase_price' => 250,
                'selling_price' => 350,
                'reorder_level' => 15,
                'is_active' => true,
            ],
            [
                'category' => 'Cleaning Supplies',
                'unit' => 'Bottle',
                'name' => 'Liquid Hand Soap',
                'sku' => 'CLEAN-001',
                'barcode' => '100000000009',
                'description' => 'Liquid hand-washing soap.',
                'purchase_price' => 180,
                'selling_price' => 250,
                'reorder_level' => 10,
                'is_active' => true,
            ],
        ];

        foreach ($products as $data) {
            $category = Category::query()
                ->where('name', $data['category'])
                ->first();

            $unit = Unit::active()
                ->where('name', $data['unit'])
                ->first();

            if (! $category || ! $unit) {
                $this->command?->warn(
                    "Skipped {$data['name']}: category or unit was not found."
                );

                continue;
            }

            $slug = Str::slug($data['name']);

            Product::withTrashed()->updateOrCreate(
                ['sku' => $data['sku']],
                [
                    'category_id' => $category->id,
                    'unit_id' => $unit->id,
                    'name' => $data['name'],
                    'slug' => $slug,
                    'barcode' => $data['barcode'],
                    'description' => $data['description'],
                    'purchase_price' => $data['purchase_price'],
                    'selling_price' => $data['selling_price'],
                    'reorder_level' => $data['reorder_level'],
                    'is_active' => $data['is_active'],
                    'deleted_at' => null,
                ]
            );
        }

        $this->command?->info('Product seeding completed.');
    }
}
