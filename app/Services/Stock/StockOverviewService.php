<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class StockOverviewService
{
    private const DEFAULT_PER_PAGE = 15;

    private const MAX_PER_PAGE = 100;

    /**
     * Retrieve paginated warehouse stock balances.
     *
     * @param array{
     *     warehouse_id?: int|string|null,
     *     product_id?: int|string|null
     * } $filters
     */
    public function paginate(
        array $filters,
        int $perPage = self::DEFAULT_PER_PAGE
    ): LengthAwarePaginator {
        $filters = $this->normalizeFilters($filters);

        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        $query = WarehouseStock::query()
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
            ->when(
                $filters['warehouse_id'] !== null,
                fn (Builder $query) => $query->where(
                    'warehouse_stocks.warehouse_id',
                    $filters['warehouse_id']
                )
            )
            ->when(
                $filters['product_id'] !== null,
                fn (Builder $query) => $query->where(
                    'warehouse_stocks.product_id',
                    $filters['product_id']
                )
            )
            ->orderBy('warehouses.name')
            ->orderBy('warehouses.code')
            ->orderBy('products.name')
            ->orderBy('warehouse_stocks.id');

        return $query
            ->paginate($perPage)
            ->appends($this->filledFilters($filters));
    }

    /**
     * Retrieve active warehouses for filter controls.
     *
     * @return Collection<int, Warehouse>
     */
    public function activeWarehouses(): Collection
    {
        return Warehouse::active()
            ->orderBy('name')
            ->orderBy('code')
            ->get();
    }

    /**
     * Retrieve active products with their category and unit.
     *
     * @return Collection<int, Product>
     */
    public function activeProducts(): Collection
    {
        return Product::active()
            ->with([
                'category',
                'unit',
            ])
            ->orderBy('name')
            ->get();
    }

    /**
     * Normalize supported stock overview filters.
     *
     * @param array<string, mixed> $filters
     * @return array{
     *     warehouse_id: int|string|null,
     *     product_id: int|string|null
     * }
     */
    private function normalizeFilters(array $filters): array
    {
        return [
            'warehouse_id' => $this->normalizeIdentifier(
                $filters['warehouse_id'] ?? null
            ),
            'product_id' => $this->normalizeIdentifier(
                $filters['product_id'] ?? null
            ),
        ];
    }

    /**
     * Normalize an optional positive numeric identifier.
     */
    private function normalizeIdentifier(mixed $value): int|string|null
    {
        if (
            $value === null
            || $value === ''
            || (! is_int($value) && ! is_string($value))
        ) {
            return null;
        }

        if (is_string($value) && ! ctype_digit($value)) {
            return null;
        }

        if ((int) $value < 1) {
            return null;
        }

        return $value;
    }

    /**
     * Remove empty filters before appending them to pagination links.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function filledFilters(array $filters): array
    {
        return array_filter(
            $filters,
            static fn (mixed $value): bool =>
                $value !== null && $value !== ''
        );
    }
}
