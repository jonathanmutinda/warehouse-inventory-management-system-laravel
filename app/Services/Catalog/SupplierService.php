<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Supplier;
use App\Services\Audit\AuditLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierService
{
    private const BALANCE_FIELDS = [
        'opening_balance',
        'current_balance',
    ];

    private const AUDIT_FIELDS = [
        'name',
        'company_name',
        'email',
        'phone',
        'address',
        'tax_number',
        'opening_balance',
        'current_balance',
        'is_active',
    ];

    public function __construct(
        private readonly AuditLogService $audit,
    ) {
    }

    public function list(): Builder
    {
        return Supplier::query()->latest();
    }

    /**
     * Register a supplier and initialize its balances.
     */
    public function create(array $data): Supplier
    {
        return DB::transaction(function () use ($data): Supplier {
            $openingBalance = $this->normalizeBalance(
                $data['opening_balance'] ?? 0
            );

            $data['opening_balance'] = $openingBalance;
            $data['current_balance'] = $this->normalizeBalance(
                $data['current_balance'] ?? $openingBalance
            );

            $supplier = Supplier::create($data)->refresh();

            $this->audit->record(
                event: 'created',
                module: 'suppliers',
                auditable: $supplier,
                description: sprintf(
                    'Supplier "%s" was created.',
                    $supplier->name
                ),
                newValues: $this->auditValues($supplier),
                metadata: [
                    'model' => 'supplier',
                ],
            );

            return $supplier;
        });
    }

    /**
     * Update supplier information without overwriting balances.
     */
    public function update(Supplier $supplier, array $data): Supplier
    {
        return DB::transaction(function () use ($supplier, $data): Supplier {
            $supplier = Supplier::query()
                ->lockForUpdate()
                ->findOrFail($supplier->getKey());

            $oldValues = $this->auditValues($supplier);

            // Financial balances must be changed through financial workflows.
            foreach (self::BALANCE_FIELDS as $field) {
                unset($data[$field]);
            }

            $supplier->update($data);
            $supplier->refresh();

            [$oldChanges, $newChanges] = $this->changedAuditValues(
                $oldValues,
                $this->auditValues($supplier)
            );

            if ($newChanges !== []) {
                $this->audit->record(
                    event: 'updated',
                    module: 'suppliers',
                    auditable: $supplier,
                    description: sprintf(
                        'Supplier "%s" was updated.',
                        $supplier->name
                    ),
                    oldValues: $oldChanges,
                    newValues: $newChanges,
                    metadata: [
                        'model' => 'supplier',
                    ],
                );
            }

            return $supplier;
        });
    }

    /**
     * Soft-delete suppliers without purchase order history.
     */
    public function delete(Supplier $supplier): bool|null
    {
        return DB::transaction(function () use ($supplier): bool|null {
            $supplier = Supplier::query()
                ->lockForUpdate()
                ->findOrFail($supplier->getKey());

            if ($supplier->purchaseOrders()->exists()) {
                throw ValidationException::withMessages([
                    'supplier' => 'This supplier cannot be deleted because purchase orders are associated with it. Deactivate the supplier instead.',
                ]);
            }

            $oldValues = $this->auditValues($supplier);
            $supplierName = $supplier->name;

            $deleted = $supplier->delete();

            if ($deleted) {
                $this->audit->record(
                    event: 'deleted',
                    module: 'suppliers',
                    auditable: $supplier,
                    description: sprintf(
                        'Supplier "%s" was deleted.',
                        $supplierName
                    ),
                    oldValues: $oldValues,
                    metadata: [
                        'model' => 'supplier',
                    ],
                );
            }

            return $deleted;
        });
    }

    /**
     * Normalize monetary values.
     */
    private function normalizeBalance(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.00;
        }

        return round((float) $value, 2);
    }

    /**
     * Collect supplier values for audit history.
     *
     * @return array<string, mixed>
     */
    private function auditValues(Supplier $supplier): array
    {
        $values = [];

        foreach (self::AUDIT_FIELDS as $field) {
            $values[$field] = $supplier->getAttribute($field);
        }

        return $values;
    }

    /**
     * Identify fields whose values have changed.
     *
     * @param array<string, mixed> $oldValues
     * @param array<string, mixed> $newValues
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function changedAuditValues(
        array $oldValues,
        array $newValues
    ): array {
        $before = [];
        $after = [];

        foreach ($newValues as $field => $newValue) {
            $oldValue = $oldValues[$field] ?? null;

            if ($oldValue === $newValue) {
                continue;
            }

            $before[$field] = $oldValue;
            $after[$field] = $newValue;
        }

        return [$before, $after];
    }
}
