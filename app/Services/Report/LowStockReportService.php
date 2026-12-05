<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Models\Category;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;

class LowStockReportService
{
    private const PER_PAGE = 15;

    private const AVAILABLE_QUANTITY_EXPRESSION =
        '(warehouse_stocks.quantity - warehouse_stocks.reserved_quantity)';

    /**
     * @param array{
     *     warehouse_id?: int|string|null,
     *     category_id?: int|string|null,
     *     stock_status?: string|null
     * } $filters
     *
     * @return array{
     *     lowStockRows: LengthAwarePaginator,
     *     warehouses: Collection<int, Warehouse>,
     *     categories: Collection<int, Category>,
     *     filters: array<string, mixed>
     * }
     */
    public function generate(array $filters): array
    {
        $normalizedFilters = $this->normalizeFilters($filters);

        return [
            'lowStockRows' => $this->lowStockRows($normalizedFilters),
            'warehouses' => $this->activeWarehouses(),
            'categories' => $this->activeCategories(),
            'filters' => $normalizedFilters,
        ];
    }

    /**
     * Generate low-stock report rows for CSV export.
     *
     * Uses lazy loading to avoid loading the entire report
     * into memory at once.
     *
     * @param array{
     *     warehouse_id?: int|string|null,
     *     category_id?: int|string|null,
     *     stock_status?: string|null
     * } $filters
     *
     * @return LazyCollection<int, array<int, string>>
     */
    public function exportRows(array $filters): LazyCollection
    {
        return $this->baseLowStockQuery(
            $this->normalizeFilters($filters)
        )
            ->lazy()
            ->map(function (WarehouseStock $stock): array {
                $warehouse = $stock->warehouse;
                $product = $stock->product;

                return [
                    $warehouse?->name ?? '',
                    $product?->sku ?? '',
                    $product?->name ?? '',
                    $product?->category?->name ?? '',
                    $this->formatDecimal($stock->quantity, 4),
                    $this->formatDecimal($stock->reserved_quantity, 4),
                    $this->formatDecimal($stock->available_quantity, 4),
                    $this->formatDecimal($product?->reorder_level, 2),
                    $this->formatDecimal($stock->shortage_quantity, 4),
                ];
            });
    }

    /**
     * Retrieve paginated low-stock records.
     *
     * @param array<string, mixed> $filters
     */
    private function lowStockRows(array $filters): LengthAwarePaginator
    {
        return $this->baseLowStockQuery($filters)
            ->paginate(self::PER_PAGE)
            ->appends($this->filledFilters($filters));
    }

    /**
     * Build the common low-stock query used by the report
     * and CSV export.
     *
     * @param array<string, mixed> $filters
     */
    private function baseLowStockQuery(array $filters): Builder
    {
        $availableQuantity = self::AVAILABLE_QUANTITY_EXPRESSION;

        $shortageQuantity = "CASE
            WHEN products.reorder_level - {$availableQuantity} > 0
                THEN products.reorder_level - {$availableQuantity}
            ELSE 0
        END";

        return WarehouseStock::query()
            ->with([
                'warehouse',
                'product.category',
                'product.unit',
            ])
            ->join(
                'warehouses',
                'warehouse_stocks.warehouse_id',
                '=',
                'warehouses.id'
            )
            ->join(
                'products',
                'warehouse_stocks.product_id',
                '=',
                'products.id'
            )
            ->select('warehouse_stocks.*')
            ->selectRaw(
                "{$availableQuantity} as available_quantity"
            )
            ->selectRaw(
                "{$shortageQuantity} as shortage_quantity"
            )
            ->selectRaw(
                "CASE
                    WHEN {$availableQuantity} <= 0
                        THEN 'out_of_stock'
                    ELSE 'low_stock'
                END as stock_status"
            )
            ->whereRaw(
                "{$availableQuantity} <= products.reorder_level"
            )
            ->when(
                $filters['warehouse_id'] ?? null,
                fn (Builder $query, $warehouseId) => $query->where(
                    'warehouse_stocks.warehouse_id',
                    $warehouseId
                )
            )
            ->when(
                $filters['category_id'] ?? null,
                fn (Builder $query, $categoryId) => $query->where(
                    'products.category_id',
                    $categoryId
                )
            )
            ->when(
                $filters['stock_status'] ?? null,
                function (Builder $query, string $stockStatus) use ($availableQuantity): void {
                    match ($stockStatus) {
                        'low_stock' => $query
                            ->whereRaw("{$availableQuantity} > 0")
                            ->whereRaw(
                                "{$availableQuantity} <= products.reorder_level"
                            ),

                        'out_of_stock' => $query->whereRaw(
                            "{$availableQuantity} <= 0"
                        ),

                        default => null,
                    };
                }
            )
            ->orderByRaw("{$shortageQuantity} DESC")
            ->orderBy('warehouses.name')
            ->orderBy('warehouses.code')
            ->orderBy('products.name')
            ->orderBy('warehouse_stocks.id');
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
     * Retrieve active categories for the report filter.
     *
     * @return Collection<int, Category>
     */
    private function activeCategories(): Collection
    {
        return Category::active()
            ->orderBy('name')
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
            'warehouse_id' => $filters['warehouse_id'] ?? null,
            'category_id' => $filters['category_id'] ?? null,
            'stock_status' => $filters['stock_status'] ?? null,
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
