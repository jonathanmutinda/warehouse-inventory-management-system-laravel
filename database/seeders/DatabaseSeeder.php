<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,

            UnitSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            SupplierSeeder::class,
            WarehouseSeeder::class,

            SuperAdminSeeder::class,
            WarehouseUserSeeder::class,
            StockTransactionSeeder::class,
            PurchaseOrderSeeder::class,
        ]);
    }
}
