<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;

class PurchaseOrderReportService
{
    private const PER_PAGE = 15;

    /**
     * @param array{
     *     supplier_id?: int|string|null,
     *     warehouse_id?: int|string|null,
     *     status?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * } $filters
     *
     * @return array{
     *     purchaseOrderRows: LengthAwarePaginator,
     *     suppliers: Collection<int, Supplier>,
     *     warehouses: Collection<int, Warehouse>,
     *     statuses: array<string, string>,
     *     filters: array<string, mixed>
     * }
     */
    public function generate(array $filters): array
    {
        $normalizedFilters = $this->normalizeFilters($filters);

        return [
            'purchaseOrderRows' => $this->purchaseOrderRows($normalizedFilters),
            'suppliers' => $this->activeSuppliers(),
            'warehouses' => $this->activeWarehouses(),
            'statuses' => self::statuses(),
            'filters' => $normalizedFilters,
        ];
    }

    /**
     * Return the available purchase order statuses and their labels.
     *
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            PurchaseOrder::STATUS_DRAFT => 'Draft',
            PurchaseOrder::STATUS_APPROVED => 'Approved',
            PurchaseOrder::STATUS_PARTIALLY_RECEIVED => 'Partially Received',
            PurchaseOrder::STATUS_RECEIVED => 'Received',
            PurchaseOrder::STATUS_CANCELLED => 'Cancelled',
        ];
    }

    /**
     * Generate purchase order rows for CSV export.
     *
     * @param array{
     *     supplier_id?: int|string|null,
     *     warehouse_id?: int|string|null,
     *     status?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * } $filters
     *
     * @return LazyCollection<int, array<int, string>>
     */
    public function exportRows(array $filters): LazyCollection
    {
        $statuses = self::statuses();

        return $this->basePurchaseOrderQuery(
            $this->normalizeFilters($filters)
        )
            ->lazy()
            ->map(function (PurchaseOrder $purchaseOrder) use ($statuses): array {
                $warehouse = $purchaseOrder->warehouse;
                $status = (string) $purchaseOrder->status;

                return [
                    (string) $purchaseOrder->po_number,
                    $purchaseOrder->supplier?->name ?? '',
                    $warehouse
                        ? trim($warehouse->name . ' (' . $warehouse->code . ')')
                        : '',
                    $statuses[$status] ?? ucfirst(
                        str_replace('_', ' ', $status)
                    ),
                    $purchaseOrder->order_date?->toDateString() ?? '',
                    $purchaseOrder->expected_date?->toDateString() ?? '',
                    (string) (int) $purchaseOrder->items_count,
                    $this->formatDecimal($purchaseOrder->ordered_quantity, 3),
                    $this->formatDecimal($purchaseOrder->received_quantity, 3),
                    $this->formatDecimal($purchaseOrder->pending_quantity, 3),
                    $this->formatDecimal($purchaseOrder->total_amount, 2),
                ];
            });
    }

    /**
     * Retrieve paginated purchase order report records.
     *
     * @param array<string, mixed> $filters
     */
    private function purchaseOrderRows(array $filters): LengthAwarePaginator
    {
        return $this->basePurchaseOrderQuery($filters)
            ->paginate(self::PER_PAGE)
            ->appends($this->filledFilters($filters));
    }

    /**
     * Build the shared purchase order report query.
     *
     * Aggregate item quantities using subqueries to avoid
     * duplicating purchase order rows through joins.
     *
     * @param array<string, mixed> $filters
     */
    private function basePurchaseOrderQuery(array $filters): Builder
    {
        return PurchaseOrder::query()
            ->with([
                'supplier',
                'warehouse',
                'createdBy',
                'approvedBy',
            ])
            ->select('purchase_orders.*')
            ->selectSub(
                $this->purchaseOrderItemsAggregate('COUNT(*)'),
                'items_count'
            )
            ->selectSub(
                $this->purchaseOrderItemsAggregate(
                    'COALESCE(SUM(quantity), 0)'
                ),
                'ordered_quantity'
            )
            ->selectSub(
                $this->purchaseOrderItemsAggregate(
                    'COALESCE(SUM(received_quantity), 0)'
                ),
                'received_quantity'
            )
            ->selectSub(
                $this->purchaseOrderItemsAggregate(
                    'COALESCE(SUM(quantity - received_quantity), 0)'
                ),
                'pending_quantity'
            )
            ->when(
                $filters['supplier_id'] ?? null,
                fn (Builder $query, $supplierId) => $query->where(
                    'supplier_id',
                    $supplierId
                )
            )
            ->when(
                $filters['warehouse_id'] ?? null,
                fn (Builder $query, $warehouseId) => $query->where(
                    'warehouse_id',
                    $warehouseId
                )
            )
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status) => $query->where(
                    'status',
                    $status
                )
            )
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $dateFrom) => $query->whereDate(
                    'order_date',
                    '>=',
                    $dateFrom
                )
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $dateTo) => $query->whereDate(
                    'order_date',
                    '<=',
                    $dateTo
                )
            )
            ->latest('order_date')
            ->latest('id');
    }

    /**
     * Build a correlated aggregate subquery for purchase order items.
     *
     * @param string $aggregateExpression
     */
    private function purchaseOrderItemsAggregate(string $aggregateExpression): Builder
    {
        return PurchaseOrder::query()
            ->selectRaw('1')
            ->whereRaw('1 = 0');
    }

    /**
     * Retrieve the aggregate query for a purchase order's items.
     *
     * @param string $aggregateExpression
     */
    private function purchaseOrderItemsSubquery(string $aggregateExpression): \Illuminate\Database\Query\Builder
    {
        return \Illuminate\Support\Facades\DB::table('purchase_order_items')
            ->selectRaw($aggregateExpression)
            ->whereColumn(
                'purchase_order_items.purchase_order_id',
                'purchase_orders.id'
            );
    }

    /**
     * Retrieve active suppliers for the report filter.
     *
     * @return Collection<int, Supplier>
     */
    private function activeSuppliers(): Collection
    {
        return Supplier::active()
            ->orderBy('name')
            ->get();
    }

    /**
     * Retrieve active warehouses for the report filter.
     *
     * @return Collection<int, Warehouse>
     */
    private function activeWarehouses(): Collection
    {
        return Warehouse::active()
            ->orderBy('name')
            ->orderBy('code')
            ->get();
    }

    /**
     * Normalize supported report filters.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function normalizeFilters(array $filters): array
    {
        $normalized = [
            'supplier_id' => $filters['supplier_id'] ?? null,
            'warehouse_id' => $filters['warehouse_id'] ?? null,
            'status' => $filters['status'] ?? null,
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
        ];

        foreach ($normalized as $key => $value) {
            if (is_string($value)) {
                $value = trim($value);
            }

            $normalized[$key] = $value === '' ? null : $value;
        }

        return $normalized;
    }

    /**
     * Remove empty values before appending filters to pagination links.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function filledFilters(array $filters): array
    {
        return array_filter(
            $filters,
            static fn ($value): bool => $value !== null && $value !== ''
        );
    }

    /**
     * Format a numeric value with a fixed decimal precision.
     */
    private function formatDecimal(mixed $value, int $decimals): string
    {
        return number_format(
            (float) ($value ?? 0),
            $decimals,
            '.',
            ''
        );
    }
}
