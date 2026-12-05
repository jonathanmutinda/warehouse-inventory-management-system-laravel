<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\LazyCollection;

class StockMovementReportService
{
    private const PER_PAGE = 15;

    /**
     * @var array<string, string>
     */
    private const MOVEMENT_TYPES = [
        'opening_balance' => 'Opening Balance',
        'adjustment_in' => 'Adjustment In',
        'adjustment_out' => 'Adjustment Out',
        'purchase_in' => 'Purchase In',
        'stock_in' => 'Stock In',
        'stock_out' => 'Stock Out',
        'transfer_in' => 'Transfer In',
        'transfer_out' => 'Transfer Out',
    ];

    /**
     * @param array{
     *     warehouse_id?: int|string|null,
     *     product_id?: int|string|null,
     *     movement_type?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * } $filters
     *
     * @return array{
     *     movementRows: LengthAwarePaginator,
     *     warehouses: Collection<int, Warehouse>,
     *     products: Collection<int, Product>,
     *     movementTypes: array<string, string>,
     *     filters: array<string, mixed>
     * }
     */
    public function generate(array $filters): array
    {
        $normalizedFilters = $this->normalizeFilters($filters);

        return [
            'movementRows' => $this->movementRows($normalizedFilters),
            'warehouses' => $this->activeWarehouses(),
            'products' => $this->activeProducts(),
            'movementTypes' => self::movementTypes(),
            'filters' => $normalizedFilters,
        ];
    }

    /**
     * Return the supported movement types and their display labels.
     *
     * @return array<string, string>
     */
    public static function movementTypes(): array
    {
        return self::MOVEMENT_TYPES;
    }

    /**
     * Generate stock movement rows for CSV export.
     *
     * Lazy loading avoids loading the entire report into memory.
     *
     * @param array{
     *     warehouse_id?: int|string|null,
     *     product_id?: int|string|null,
     *     movement_type?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * } $filters
     *
     * @return LazyCollection<int, array<int, string>>
     */
    public function exportRows(array $filters): LazyCollection
    {
        $movementTypes = self::movementTypes();

        return $this->baseMovementQuery(
            $this->normalizeFilters($filters)
        )
            ->lazy()
            ->map(function (StockMovement $movement) use ($movementTypes): array {
                $warehouse = $movement->warehouse;
                $product = $movement->product;

                $movementType = (string) $movement->movement_type;
                $referenceType = $movement->reference_type;

                return [
                    $movement->created_at?->format('Y-m-d H:i:s') ?? '',
                    $warehouse?->name ?? '',
                    $product?->sku ?? '',
                    $product?->name ?? '',
                    $movementTypes[$movementType] ?? ucfirst(
                        str_replace('_', ' ', $movementType)
                    ),
                    $this->formatDecimal($movement->quantity, 4),
                    $this->formatDecimal($movement->balance_after, 4),
                    $referenceType ? class_basename($referenceType) : '',
                    $movement->reference_id === null
                        ? ''
                        : (string) $movement->reference_id,
                ];
            });
    }

    /**
     * Retrieve paginated stock movement records.
     *
     * @param array<string, mixed> $filters
     */
    private function movementRows(array $filters): LengthAwarePaginator
    {
        return $this->baseMovementQuery($filters)
            ->paginate(self::PER_PAGE)
            ->appends($this->filledFilters($filters));
    }

    /**
     * Build the common stock movement query used by the report
     * and CSV export.
     *
     * @param array<string, mixed> $filters
     */
    private function baseMovementQuery(array $filters): Builder
    {
        return StockMovement::query()
            ->with([
                'warehouse',
                'product.category',
                'product.unit',
                'creator',
            ])
            ->when(
                $filters['warehouse_id'] ?? null,
                fn (Builder $query, $warehouseId) => $query->where(
                    'warehouse_id',
                    $warehouseId
                )
            )
            ->when(
                $filters['product_id'] ?? null,
                fn (Builder $query, $productId) => $query->where(
                    'product_id',
                    $productId
                )
            )
            ->when(
                $filters['movement_type'] ?? null,
                fn (Builder $query, string $movementType) => $query->where(
                    'movement_type',
                    $movementType
                )
            )
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $dateFrom) => $query->where(
                    'created_at',
                    '>=',
                    Carbon::parse($dateFrom)->startOfDay()
                )
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $dateTo) => $query->where(
                    'created_at',
                    '<=',
                    Carbon::parse($dateTo)->endOfDay()
                )
            )
            ->latest('created_at')
            ->latest('id');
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
     * Retrieve active products for the report filter.
     *
     * @return Collection<int, Product>
     */
    private function activeProducts(): Collection
    {
        return Product::active()
            ->with(['category', 'unit'])
            ->orderBy('name')
            ->get();
    }

    /**
     * Normalize the supported report filters.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function normalizeFilters(array $filters): array
    {
        $normalized = [
            'warehouse_id' => $filters['warehouse_id'] ?? null,
            'product_id' => $filters['product_id'] ?? null,
            'movement_type' => $filters['movement_type'] ?? null,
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
