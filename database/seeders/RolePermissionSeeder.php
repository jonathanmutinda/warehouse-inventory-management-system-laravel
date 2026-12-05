<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use RuntimeException;

class RolePermissionSeeder extends Seeder
{
    /**
     * Attach default permissions to default roles.
     */
    public function run(): void
    {
        $allPermissionIds = Permission::query()
            ->where('is_active', true)
            ->pluck('id')
            ->all();

        $managerPermissionSlugs = [
            'dashboard.view',
            'users.view',
            'users.create',
            'users.update',
            'roles.view',
            'roles.create',
            'roles.update',
            'products.view',
            'products.create',
            'products.update',
            'products.delete',
            'categories.view',
            'categories.create',
            'categories.update',
            'categories.delete',
            'suppliers.view',
            'suppliers.create',
            'suppliers.update',
            'suppliers.delete',
            'warehouses.view',
            'warehouses.create',
            'warehouses.update',
            'warehouses.delete',
            'purchase-orders.view',
            'purchase-orders.create',
            'purchase-orders.update',
            'purchase-orders.delete',
            'purchase-orders.approve',
            'purchase-orders.receive',
            'stock.view',
            'stock-adjustments.create',
            'stock-in.view',
            'stock-in.create',
            'stock-out.view',
            'stock-out.create',
            'stock-transfer.view',
            'stock-transfer.create',
            'reports.view',
            'reports.inventory.view',
            'reports.stock-movements.view',
            'reports.low-stock.view',
            'reports.purchase-orders.view',
            'reports.export',
            'audit_logs.view',
        ];

        $warehouseStaffPermissionSlugs = [
            'dashboard.view',
            'products.view',
            'categories.view',
            'suppliers.view',
            'warehouses.view',
            'purchase-orders.view',
            'purchase-orders.receive',
            'stock.view',
            'stock-adjustments.create',
            'stock-in.view',
            'stock-in.create',
            'stock-out.view',
            'stock-out.create',
            'stock-transfer.view',
            'stock-transfer.create',
        ];

        $viewerPermissionSlugs = [
            'dashboard.view',
            'products.view',
            'categories.view',
            'suppliers.view',
            'warehouses.view',
            'purchase-orders.view',
            'stock.view',
            'reports.view',
        ];

        $managerPermissionIds = $this->getPermissionIds(
            $managerPermissionSlugs
        );

        $warehouseStaffPermissionIds = $this->getPermissionIds(
            $warehouseStaffPermissionSlugs
        );

        $viewerPermissionIds = $this->getPermissionIds(
            $viewerPermissionSlugs
        );

        $this->syncRolePermissions('super-admin', $allPermissionIds);
        $this->syncRolePermissions('manager', $managerPermissionIds);
        $this->syncRolePermissions('warehouse-staff', $warehouseStaffPermissionIds);
        $this->syncRolePermissions('viewer', $viewerPermissionIds);
    }

    /**
     * Retrieve active permission IDs and detect missing permissions.
     */
    private function getPermissionIds(array $slugs): array
    {
        $permissions = Permission::query()
            ->where('is_active', true)
            ->whereIn('slug', $slugs)
            ->get(['id', 'slug']);

        $foundSlugs = $permissions->pluck('slug')->all();

        $missingSlugs = array_diff($slugs, $foundSlugs);

        if (! empty($missingSlugs)) {
            throw new RuntimeException(
                'Missing or inactive permissions: ' .
                implode(', ', $missingSlugs)
            );
        }

        return $permissions->pluck('id')->all();
    }

    /**
     * Synchronize permissions for an active role.
     */
    private function syncRolePermissions(
        string $roleSlug,
        array $permissionIds
    ): void {
        $role = Role::query()
            ->where('slug', $roleSlug)
            ->where('is_active', true)
            ->firstOrFail();

        $role->permissions()->sync($permissionIds);
    }
}
