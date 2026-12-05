<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class StockMovementService
{
    private const DEFAULT_PER_PAGE = 15;

    private const MAX_PER_PAGE = 100;

    /**
     * Retrieve paginated stock movements using the supplied filters.
     *
     * @param array{
     *     warehouse_id?: int|string|null,
     *     product_id?: int|string|null,
     *     movement_type?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * } $filters
     */
    public function paginate(
        array $filters,
        int $perPage = self::DEFAULT_PER_PAGE
    ): LengthAwarePaginator {
        $filters = $this->normalizeFilters($filters);

        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return $this->baseQuery($filters)
            ->paginate($perPage)
            ->appends($this->filledFilters($filters));
    }

    /**
     * Retrieve active warehouses.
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
     * Return the supported stock movement labels.
     *
     * @return array<string, string>
     */
    public function movementTypes(): array
    {
        return [
            'opening_balance' => 'Opening Balance',
            'adjustment_in' => 'Adjustment In',
            'adjustment_out' => 'Adjustment Out',
            'purchase_in' => 'Purchase In',
            'stock_in' => 'Stock In',
            'stock_out' => 'Stock Out',
            'transfer_in' => 'Transfer In',
            'transfer_out' => 'Transfer Out',
        ];
    }

    /**
     * Build the stock movement query.
     *
     * @param array<string, mixed> $filters
     */
    private function baseQuery(array $filters): Builder
    {
        return StockMovement::query()
            ->with([
                'warehouse',
                'product.category',
                'product.unit',
                'creator',
            ])
            ->when(
                $filters['warehouse_id'],
                fn (Builder $query, int|string $warehouseId) => $query->where(
                    'warehouse_id',
                    $warehouseId
                )
            )
            ->when(
                $filters['product_id'],
                fn (Builder $query, int|string $productId) => $query->where(
                    'product_id',
                    $productId
                )
            )
            ->when(
                $filters['movement_type'],
                fn (Builder $query, string $movementType) => $query->where(
                    'movement_type',
                    $movementType
                )
            )
            ->when(
                $filters['date_from'],
                fn (Builder $query, string $dateFrom) => $query->where(
                    'created_at',
                    '>=',
                    Carbon::parse($dateFrom)->startOfDay()
                )
            )
            ->when(
                $filters['date_to'],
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
     * Normalize supported filters and discard unexpected values.
     *
     * @param array<string, mixed> $filters
     * @return array{
     *     warehouse_id: int|string|null,
     *     product_id: int|string|null,
     *     movement_type: string|null,
     *     date_from: string|null,
     *     date_to: string|null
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
            'movement_type' => $this->normalizeString(
                $filters['movement_type'] ?? null
            ),
            'date_from' => $this->normalizeString(
                $filters['date_from'] ?? null
            ),
            'date_to' => $this->normalizeString(
                $filters['date_to'] ?? null
            ),
        ];
    }

    /**
     * Normalize an optional numeric identifier.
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

        return $value;
    }

    /**
     * Normalize an optional string filter.
     */
    private function normalizeString(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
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
