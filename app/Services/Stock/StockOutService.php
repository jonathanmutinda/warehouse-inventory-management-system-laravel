<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockOut;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\Audit\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockOutService
{
    private const DOCUMENT_NUMBER_ATTEMPTS = 100;

    private const DEFAULT_PER_PAGE = 10;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * Retrieve paginated stock-out records.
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

        $query = StockOut::query()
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
     * Create a stock-out document and deduct the corresponding stock.
     *
     * All document, item, stock balance and movement changes are
     * committed together in a single database transaction.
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
    public function create(array $data, User $user): StockOut
    {
        if (empty($data['items'])) {
            throw ValidationException::withMessages([
                'items' => 'At least one stock-out item is required.',
            ]);
        }

        $result = DB::transaction(function () use ($data, $user): array {
            $stockOut = StockOut::query()->create([
                'document_no' => $this->generateDocumentNo(),
                'warehouse_id' => $data['warehouse_id'],
                'stock_date' => $data['stock_date'],
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $user->id,
            ]);

            $movementIds = [];

            foreach ($data['items'] as $index => $item) {
                $quantity = round((float) $item['quantity'], 4);

                $this->validateQuantity($quantity, $index);

                $productId = (int) $item['product_id'];
                $warehouseId = (int) $stockOut->warehouse_id;
                $itemRemarks = $item['remarks'] ?? null;

                $stock = $this->lockedWarehouseStock(
                    $warehouseId,
                    $productId,
                    $index
                );

                $currentQuantity = round(
                    (float) $stock->quantity,
                    4
                );

                $reservedQuantity = round(
                    (float) $stock->reserved_quantity,
                    4
                );

                $availableQuantity = round(
                    $currentQuantity - $reservedQuantity,
                    4
                );

                if ($quantity > $availableQuantity) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => 'The requested quantity exceeds available stock for the selected warehouse and product.',
                    ]);
                }

                $balanceAfter = round(
                    $currentQuantity - $quantity,
                    4
                );

                $this->ensureStockCanSettle(
                    $balanceAfter,
                    $reservedQuantity,
                    $index
                );

                $stockOut->items()->create([
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'remarks' => $itemRemarks,
                ]);

                $stock->update([
                    'quantity' => $balanceAfter,
                ]);

                $movement = StockMovement::query()->create([
                    'warehouse_id' => $warehouseId,
                    'product_id' => $productId,
                    'movement_type' => 'stock_out',
                    'quantity' => $quantity,
                    'balance_after' => $balanceAfter,
                    'reference_type' => StockOut::class,
                    'reference_id' => $stockOut->id,
                    'remarks' => $itemRemarks ?: ($data['remarks'] ?? null),
                    'created_by' => $user->id,
                ]);

                $movementIds[] = $movement->id;
            }

            return [
                'stock_out' => $this->loadForShow($stockOut),
                'movement_ids' => $movementIds,
            ];
        }, 3);

        /** @var StockOut $stockOut */
        $stockOut = $result['stock_out'];

        $this->auditLogService->record(
            event: 'stock_out_created',
            module: 'stock_outs',
            auditable: $stockOut,
            description: sprintf(
                'Stock out "%s" was created from warehouse "%s".',
                $stockOut->document_no,
                $stockOut->warehouse?->name ?? 'Unknown Warehouse',
            ),
            newValues: $this->auditValues($stockOut),
            metadata: [
                'model' => 'stock_out',
                'stock_out_id' => $stockOut->id,
                'warehouse_id' => $stockOut->warehouse_id,
                'movement_ids' => $result['movement_ids'],
            ],
        );

        return $stockOut;
    }

    /**
     * Refresh a stock-out document and load its display relationships.
     */
    public function loadForShow(StockOut $stockOut): StockOut
    {
        return $stockOut->refresh()->load([
            'warehouse',
            'creator',
            'items.product',
        ]);
    }

    /**
     * Retrieve stock movements belonging to a stock-out document.
     *
     * @return Collection<int, StockMovement>
     */
    public function movements(StockOut $stockOut): Collection
    {
        return StockMovement::query()
            ->with([
                'product',
                'creator',
            ])
            ->where('reference_type', StockOut::class)
            ->where('reference_id', $stockOut->id)
            ->latest('id')
            ->get();
    }

    /**
     * Generate the next stock-out document number.
     *
     * Expected format: SO-YYYYMMDD-0001.
     *
     * This method must execute inside a database transaction.
     */
    private function generateDocumentNo(): string
    {
        $prefix = 'SO-' . now()->format('Ymd') . '-';

        $lastDocumentNo = StockOut::query()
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

            if (! StockOut::query()->where('document_no', $documentNo)->exists()) {
                return $documentNo;
            }

            $nextNumber++;
        }

        throw ValidationException::withMessages([
            'document_no' => 'Unable to generate a unique stock out document number.',
        ]);
    }

    /**
     * Retrieve an existing warehouse stock record under a row lock.
     */
    private function lockedWarehouseStock(
        int $warehouseId,
        int $productId,
        int $itemIndex
    ): WarehouseStock {
        $stock = WarehouseStock::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if ($stock !== null) {
            return $stock;
        }

        throw ValidationException::withMessages([
            "items.{$itemIndex}.quantity" => 'No stock balance exists for the selected warehouse and product.',
        ]);
    }

    /**
     * Validate a stock-out quantity.
     */
    private function validateQuantity(
        float $quantity,
        int $itemIndex
    ): void {
        if (! is_finite($quantity) || $quantity <= 0) {
            throw ValidationException::withMessages([
                "items.{$itemIndex}.quantity" => 'The stock-out quantity must be greater than zero.',
            ]);
        }
    }

    /**
     * Ensure stock remains non-negative and sufficient for reservations.
     */
    private function ensureStockCanSettle(
        float $balanceAfter,
        float $reservedQuantity,
        int $itemIndex
    ): void {
        if ($balanceAfter < 0) {
            throw ValidationException::withMessages([
                "items.{$itemIndex}.quantity" => 'Stock quantity cannot be reduced below zero.',
            ]);
        }

        if ($balanceAfter < $reservedQuantity) {
            throw ValidationException::withMessages([
                "items.{$itemIndex}.quantity" => 'Stock quantity cannot be lower than reserved quantity.',
            ]);
        }
    }

    /**
     * Build audit information for a stock-out document.
     *
     * @return array<string, mixed>
     */
    private function auditValues(StockOut $stockOut): array
    {
        return [
            'stock_out_id' => $stockOut->id,
            'reference_no' => $stockOut->document_no,
            'warehouse_id' => $stockOut->warehouse_id,
            'warehouse_name' => $stockOut->warehouse?->name,
            'stock_out_date' => $stockOut->stock_date?->toDateString(),
            'total_items' => $stockOut->items->count(),
            'total_quantity' => $this->formatQuantity(
                (float) $stockOut->items->sum(
                    fn ($item): float => (float) $item->quantity
                )
            ),
            'remarks' => $stockOut->remarks,
            'items' => $stockOut->items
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
            static fn (mixed $value): bool =>
                $value !== null && $value !== ''
        );
    }
}
