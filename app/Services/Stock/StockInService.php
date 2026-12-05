<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Models\Product;
use App\Models\StockIn;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\Audit\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockInService
{
    private const DOCUMENT_NUMBER_ATTEMPTS = 100;

    private const DEFAULT_PER_PAGE = 10;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * Retrieve paginated stock-in records using the supplied filters.
     *
     * @param array{
     *     warehouse_id?: int|string|null,
     *     product_id?: int|string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * } $filters
     */
    public function paginate(
        array $filters,
        int $perPage = self::DEFAULT_PER_PAGE
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        $query = StockIn::query()
            ->with([
                'warehouse',
                'creator',
                'items.product',
            ])
            ->when(
                $filters['warehouse_id'] ?? null,
                fn (Builder $query, int|string $warehouseId) => $query->where(
                    'warehouse_id',
                    $warehouseId
                )
            )
            ->when(
                $filters['product_id'] ?? null,
                fn (Builder $query, int|string $productId) => $query->whereHas(
                    'items',
                    fn (Builder $itemQuery) => $itemQuery->where(
                        'product_id',
                        $productId
                    )
                )
            )
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $dateFrom) => $query->whereDate(
                    'stock_date',
                    '>=',
                    $dateFrom
                )
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $dateTo) => $query->whereDate(
                    'stock_date',
                    '<=',
                    $dateTo
                )
            )
            ->latest('stock_date')
            ->latest('id');

        return $query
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
     * Record a stock-in document, its items and corresponding movements.
     *
     * All stock balance changes and document records are committed
     * together in one database transaction.
     *
     * @param array{
     *     warehouse_id: int|string,
     *     stock_date: string,
     *     remarks?: string|null,
     *     items: list<array{
     *         product_id: int|string,
     *         quantity: int|float|string,
     *         remarks?: string|null
     *     }>
     * } $data
     */
    public function create(array $data, User $user): StockIn
    {
        if (empty($data['items'])) {
            throw ValidationException::withMessages([
                'items' => 'At least one stock-in item is required.',
            ]);
        }

        $result = DB::transaction(function () use ($data, $user): array {
            $stockIn = StockIn::query()->create([
                'document_no' => $this->generateDocumentNo(),
                'warehouse_id' => $data['warehouse_id'],
                'stock_date' => $data['stock_date'],
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $user->id,
            ]);

            $movementIds = [];

            foreach ($data['items'] as $item) {
                $quantity = round((float) $item['quantity'], 4);

                $this->validateQuantity($quantity);

                $itemRemarks = $item['remarks'] ?? null;
                $productId = (int) $item['product_id'];
                $warehouseId = (int) $stockIn->warehouse_id;

                $stockIn->items()->create([
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'remarks' => $itemRemarks,
                ]);

                $stock = $this->lockedWarehouseStock(
                    $warehouseId,
                    $productId
                );

                $balanceAfter = round(
                    (float) $stock->quantity + $quantity,
                    4
                );

                $stock->update([
                    'quantity' => $balanceAfter,
                ]);

                $movement = StockMovement::query()->create([
                    'warehouse_id' => $warehouseId,
                    'product_id' => $productId,
                    'movement_type' => 'stock_in',
                    'quantity' => $quantity,
                    'balance_after' => $balanceAfter,
                    'reference_type' => StockIn::class,
                    'reference_id' => $stockIn->id,
                    'remarks' => $itemRemarks ?: ($data['remarks'] ?? null),
                    'created_by' => $user->id,
                ]);

                $movementIds[] = $movement->id;
            }

            return [
                'stock_in' => $this->loadForShow($stockIn),
                'movement_ids' => $movementIds,
            ];
        }, 3);

        /** @var StockIn $stockIn */
        $stockIn = $result['stock_in'];

        $this->auditLogService->record(
            event: 'stock_in_created',
            module: 'stock_ins',
            auditable: $stockIn,
            description: sprintf(
                'Stock in "%s" was created for warehouse "%s".',
                $stockIn->document_no,
                $stockIn->warehouse?->name ?? 'Unknown Warehouse',
            ),
            newValues: $this->auditValues($stockIn),
            metadata: [
                'model' => 'stock_in',
                'stock_in_id' => $stockIn->id,
                'warehouse_id' => $stockIn->warehouse_id,
                'movement_ids' => $result['movement_ids'],
            ],
        );

        return $stockIn;
    }

    /**
     * Refresh a stock-in document and load its display relationships.
     */
    public function loadForShow(StockIn $stockIn): StockIn
    {
        return $stockIn->refresh()->load([
            'warehouse',
            'creator',
            'items.product',
        ]);
    }

    /**
     * Retrieve movements belonging to a stock-in document.
     *
     * @return Collection<int, StockMovement>
     */
    public function movements(StockIn $stockIn): Collection
    {
        return StockMovement::query()
            ->with([
                'product',
                'creator',
            ])
            ->where('reference_type', StockIn::class)
            ->where('reference_id', $stockIn->id)
            ->latest('id')
            ->get();
    }

    /**
     * Generate the next stock-in document number.
     *
     * Expected format: SI-YYYYMMDD-0001.
     *
     * This method must execute inside a database transaction.
     */
    private function generateDocumentNo(): string
    {
        $prefix = 'SI-' . now()->format('Ymd') . '-';

        $lastDocumentNo = StockIn::query()
            ->where('document_no', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('document_no')
            ->value('document_no');

        $nextNumber = 1;

        if (
            is_string($lastDocumentNo)
            && preg_match(
                '/^' . preg_quote($prefix, '/') . '(\d+)$/',
                $lastDocumentNo,
                $matches
            )
        ) {
            $nextNumber = (int) $matches[1] + 1;
        }

        for (
            $attempt = 1;
            $attempt <= self::DOCUMENT_NUMBER_ATTEMPTS;
            $attempt++
        ) {
            $documentNo = $prefix . str_pad(
                (string) $nextNumber,
                4,
                '0',
                STR_PAD_LEFT
            );

            $exists = StockIn::query()
                ->where('document_no', $documentNo)
                ->exists();

            if (! $exists) {
                return $documentNo;
            }

            $nextNumber++;
        }

        throw ValidationException::withMessages([
            'document_no' => 'Unable to generate a unique stock in document number.',
        ]);
    }

    /**
     * Retrieve or initialize a warehouse stock record under a row lock.
     *
     * The unique warehouse/product constraint prevents duplicate
     * stock balance records.
     */
    private function lockedWarehouseStock(
        int $warehouseId,
        int $productId
    ): WarehouseStock {
        WarehouseStock::query()->insertOrIgnore([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'quantity' => 0,
            'reserved_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return WarehouseStock::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Ensure a stock-in quantity is a valid positive finite number.
     */
    private function validateQuantity(float $quantity): void
    {
        if (! is_finite($quantity) || $quantity <= 0) {
            throw ValidationException::withMessages([
                'items' => 'Each stock-in quantity must be greater than zero.',
            ]);
        }
    }

    /**
     * Build the audit information for a stock-in document.
     *
     * @return array<string, mixed>
     */
    private function auditValues(StockIn $stockIn): array
    {
        return [
            'stock_in_id' => $stockIn->id,
            'reference_no' => $stockIn->document_no,
            'warehouse_id' => $stockIn->warehouse_id,
            'warehouse_name' => $stockIn->warehouse?->name,
            'stock_in_date' => $stockIn->stock_date?->toDateString(),
            'total_items' => $stockIn->items->count(),
            'total_quantity' => $this->formatQuantity(
                (float) $stockIn->items->sum(
                    fn ($item): float => (float) $item->quantity
                )
            ),
            'remarks' => $stockIn->remarks,
            'items' => $stockIn->items
                ->map(fn ($item): array => [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name,
                    'quantity' => $item->quantity,
                    'remarks' => $item->remarks,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Format a stock quantity to four decimal places.
     */
    private function formatQuantity(float $quantity): string
    {
        return number_format($quantity, 4, '.', '');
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
            static fn ($value): bool => $value !== null && $value !== ''
        );
    }
}
