<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            [
                'name' => 'John Kamau',
                'company_name' => 'Nairobi Office Supplies Ltd',
                'email' => 'sales@nairobi-office.test',
                'phone' => '0712345678',
                'address' => 'Industrial Area, Nairobi',
                'tax_number' => 'P051234567A',
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Mary Wanjiku',
                'company_name' => 'Tech Solutions Kenya',
                'email' => 'info@techsolutions.test',
                'phone' => '0723456789',
                'address' => 'Westlands, Nairobi',
                'tax_number' => 'P052345678B',
                'opening_balance' => 15000,
                'current_balance' => 15000,
                'is_active' => true,
            ],
            [
                'name' => 'Peter Otieno',
                'company_name' => 'Modern Furniture Suppliers',
                'email' => 'orders@modernfurniture.test',
                'phone' => '0734567890',
                'address' => 'Mombasa Road, Nairobi',
                'tax_number' => 'P053456789C',
                'opening_balance' => 25000,
                'current_balance' => 18000,
                'is_active' => true,
            ],
            [
                'name' => 'Grace Njeri',
                'company_name' => 'Quality Stationery Distributors',
                'email' => 'sales@qualitystationery.test',
                'phone' => '0745678901',
                'address' => 'River Road, Nairobi',
                'tax_number' => 'P054567890D',
                'opening_balance' => 5000,
                'current_balance' => 5000,
                'is_active' => true,
            ],
            [
                'name' => 'David Mwangi',
                'company_name' => 'CleanPro Enterprises',
                'email' => 'info@cleanpro.test',
                'phone' => '0756789012',
                'address' => 'Thika Road, Nairobi',
                'tax_number' => 'P055678901E',
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Sarah Achieng',
                'company_name' => 'East Africa Building Supplies',
                'email' => 'contact@eabuilding.test',
                'phone' => '0767890123',
                'address' => 'Kisumu, Kenya',
                'tax_number' => 'P056789012F',
                'opening_balance' => 12000,
                'current_balance' => 12000,
                'is_active' => false,
            ],
        ];

        foreach ($suppliers as $data) {
            Supplier::withTrashed()->updateOrCreate(
                ['email' => $data['email']],
                [
                    ...$data,
                    'deleted_at' => null,
                ]
            );
        }

        $this->command?->info('Supplier seeding completed successfully.');
    }
}
