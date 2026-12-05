<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    /**
     * Seed sample warehouses.
     */
    public function run(): void
    {
        $warehouses = [
            [
                'code' => 'WH-001',
                'name' => 'Main Warehouse',
                'contact_person' => 'John Kamau',
                'phone' => '0712345678',
                'email' => 'main.warehouse@example.com',
                'address' => 'Industrial Area',
                'city' => 'Nairobi',
                'is_active' => true,
            ],
            [
                'code' => 'WH-002',
                'name' => 'Westlands Warehouse',
                'contact_person' => 'Mary Wanjiku',
                'phone' => '0723456789',
                'email' => 'westlands.warehouse@example.com',
                'address' => 'Westlands',
                'city' => 'Nairobi',
                'is_active' => true,
            ],
            [
                'code' => 'WH-003',
                'name' => 'Mombasa Warehouse',
                'contact_person' => 'Peter Otieno',
                'phone' => '0734567890',
                'email' => 'mombasa.warehouse@example.com',
                'address' => 'Changamwe',
                'city' => 'Mombasa',
                'is_active' => true,
            ],
            [
                'code' => 'WH-004',
                'name' => 'Kisumu Warehouse',
                'contact_person' => 'Grace Achieng',
                'phone' => '0745678901',
                'email' => 'kisumu.warehouse@example.com',
                'address' => 'Kisumu Industrial Area',
                'city' => 'Kisumu',
                'is_active' => true,
            ],
            [
                'code' => 'WH-005',
                'name' => 'Eldoret Warehouse',
                'contact_person' => 'David Kiptoo',
                'phone' => '0756789012',
                'email' => 'eldoret.warehouse@example.com',
                'address' => 'Uganda Road',
                'city' => 'Eldoret',
                'is_active' => false,
            ],
        ];

        foreach ($warehouses as $warehouseData) {
            $warehouse = Warehouse::withTrashed()->updateOrCreate(
                ['code' => $warehouseData['code']],
                $warehouseData
            );

            if ($warehouse->trashed()) {
                $warehouse->restore();
            }
        }
    }
}