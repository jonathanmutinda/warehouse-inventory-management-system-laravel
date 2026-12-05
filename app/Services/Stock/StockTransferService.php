<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\Audit\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferService
{
    private const DOCUMENT_NUMBER_ATTEMPTS = 100;

    private const DEFAULT_PER_PAGE = 10;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * Retrieve paginated stock transfers.
     *
     * @param array{
     *     from_warehouse_id?: int|string|null,
     *     to_warehouse_id?: int|string|null,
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

        $query = StockTransfer::query()
            ->with([
                'fromWarehouse',
                'toWarehouse',
                'creator',
                'items.product',
            ])
            ->when(
                $filters['from_warehouse_id'] ?? null,
                fn (Builder $query, int|string $warehouseId) => $query->where(
                    'from_warehouse_id',
                    $warehouseId
                )
            )
            ->when(
                $filters['to_warehouse_id'] ?? null,
                fn (Builder $query, int|string $warehouseId) => $query->where(
                    'to_warehouse_id',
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
                    'transfer_date',
                    '>=',
                    $dateFrom
                )
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $dateTo) => $query->whereDate(
                    'transfer_date',
                    '<=',
                    $dateTo
                )
            )
            ->latest('transfer_date')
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
     * Create a stock transfer between two warehouses.
     *
     * Both stock balance changes and their corresponding movements
     * are committed together in one database transaction.
     *
     * @param array{
     *     from_warehouse_id: int|string,
     *     to_warehouse_id: int|string,
     *     transfer_date: string,
     *     remarks?: string|null,
     *     items: list<array{
     *         product_id: int|string,
     *         quantity: int|float|string,
     *         remarks?: string|null
     *     }>
     * } $data
     */
    public function create(array $data, User $user): StockTransfer
    {
        if (empty($data['items'])) {
            throw ValidationException::withMessages([
                'items' => 'At least one stock transfer item is required.',
            ]);
        }

        $fromWarehouseId = (int) $data['from_warehouse_id'];
        $toWarehouseId = (int) $data['to_warehouse_id'];

        if ($fromWarehouseId === $toWarehouseId) {
            throw ValidationException::withMessages([
                'to_warehouse_id' => 'The destination warehouse must be different from the source warehouse.',
            ]);
        }

        $result = DB::transaction(function () use (
            $data,
            $user,
            $fromWarehouseId,
            $toWarehouseId
        ): array {
            $stockTransfer = StockTransfer::query()->create([
                'document_no' => $this->generateDocumentNo(),
                'from_warehouse_id' => $fromWarehouseId,
                'to_warehouse_id' => $toWarehouseId,
                'transfer_date' => $data['transfer_date'],
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $user->id,
            ]);

            $movementIds = [];

            foreach ($data['items'] as $index => $item) {
                $productId = (int) $item['product_id'];
                $quantity = round((float) $item['quantity'], 4);
                $itemRemarks = $item['remarks'] ?? null;

                $this->validateQuantity($quantity, $index);

                [$sourceStock, $destinationStock] =
                    $this->lockedWarehouseStocks(
                        $fromWarehouseId,
                        $toWarehouseId,
                        $productId,
                        $index
                    );

                $sourceQuantity = round(
                    (float) $sourceStock->quantity,
                    4
                );

                $sourceReservedQuantity = round(
                    (float) $sourceStock->reserved_quantity,
                    4
                );

                $sourceAvailableQuantity = round(
                    $sourceQuantity - $sourceReservedQuantity,
                    4
                );

                if ($quantity > $sourceAvailableQuantity) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => 'The requested quantity exceeds available stock in the source warehouse.',
                    ]);
                }

                $sourceBalanceAfter = round(
                    $sourceQuantity - $quantity,
                    4
                );

                $this->ensureSourceStockCanSettle(
                    $sourceBalanceAfter,
                    $sourceReservedQuantity,
                    $index
                );

                $destinationBalanceAfter = round(
                    (float) $destinationStock->quantity + $quantity,
                    4
                );

                $stockTransfer->items()->create([
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'remarks' => $itemRemarks,
                ]);

                $sourceStock->update([
                    'quantity' => $sourceBalanceAfter,
                ]);

                $destinationStock->update([
                    'quantity' => $destinationBalanceAfter,
                ]);

                $remarks = $itemRemarks ?: ($data['remarks'] ?? null);

                $transferOutMovement = StockMovement::query()->create([
                    'warehouse_id' => $fromWarehouseId,
                    'product_id' => $productId,
                    'movement_type' => 'transfer_out',
                    'quantity' => $quantity,
                    'balance_after' => $sourceBalanceAfter,
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $stockTransfer->id,
                    'remarks' => $remarks,
                    'created_by' => $user->id,
                ]);

                $transferInMovement = StockMovement::query()->create([
                    'warehouse_id' => $toWarehouseId,
                    'product_id' => $productId,
                    'movement_type' => 'transfer_in',
                    'quantity' => $quantity,
                    'balance_after' => $destinationBalanceAfter,
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $stockTransfer->id,
                    'remarks' => $remarks,
                    'created_by' => $user->id,
                ]);

                $movementIds[] = $transferOutMovement->id;
                $movementIds[] = $transferInMovement->id;
            }

            return [
                'stock_transfer' => $this->loadForShow($stockTransfer),
                'movement_ids' => $movementIds,
            ];
        }, 3);

        /** @var StockTransfer $stockTransfer */
        $stockTransfer = $result['stock_transfer'];

        $this->auditLogService->record(
            event: 'stock_transfer_created',
            module: 'stock_transfers',
            auditable: $stockTransfer,
            description: sprintf(
                'Stock transfer "%s" was created from warehouse "%s" to warehouse "%s".',
                $stockTransfer->document_no,
                $stockTransfer->fromWarehouse?->name ?? 'Unknown Source Warehouse',
                $stockTransfer->toWarehouse?->name ?? 'Unknown Destination Warehouse',
            ),
            newValues: $this->auditValues($stockTransfer),
            metadata: [
                'model' => 'stock_transfer',
                'stock_transfer_id' => $stockTransfer->id,
                'source_warehouse_id' => $stockTransfer->from_warehouse_id,
                'destination_warehouse_id' => $stockTransfer->to_warehouse_id,
                'movement_ids' => $result['movement_ids'],
            ],
        );

        return $stockTransfer;
    }

    /**
     * Refresh a transfer and load its display relationships.
     */
    public function loadForShow(StockTransfer $stockTransfer): StockTransfer
    {
        return $stockTransfer->refresh()->load([
            'fromWarehouse',
            'toWarehouse',
            'creator',
            'items.product',
        ]);
    }

    /**
     * Retrieve both stock movements belonging to a transfer.
     *
     * @return Collection<int, StockMovement>
     */
    public function movements(StockTransfer $stockTransfer): Collection
    {
        return StockMovement::query()
            ->with([
                'warehouse',
                'product',
                'creator',
            ])
            ->where('reference_type', StockTransfer::class)
            ->where('reference_id', $stockTransfer->id)
            ->orderBy('id')
            ->get();
    }

    /**
     * Generate the next transfer document number.
     *
     * Expected format: ST-YYYYMMDD-0001.
     *
     * This method is called inside the database transaction.
     */
    private function generateDocumentNo(): string
    {
        $prefix = 'ST-' . now()->format('Ymd') . '-';

        $lastDocumentNo = StockTransfer::query()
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

            if (! StockTransfer::query()->where('document_no', $documentNo)->exists()) {
                return $documentNo;
            }

            $nextNumber++;
        }

        throw ValidationException::withMessages([
            'document_no' => 'Unable to generate a unique stock transfer document number.',
        ]);
    }

    /**
     * Lock source and destination stock rows in a consistent order.
     *
     * A missing destination balance is initialized with zero stock.
     *
     * @return array{0: WarehouseStock, 1: WarehouseStock}
     */
    private function lockedWarehouseStocks(
        int $fromWarehouseId,
        int $toWarehouseId,
        int $productId,
        int $itemIndex
    ): array {
        $warehouseIds = [
            $fromWarehouseId,
            $toWarehouseId,
        ];

        sort($warehouseIds, SORT_NUMERIC);

        /*
         * Ensure the destination balance exists.
         *
         * The unique warehouse/product index prevents duplicate balances.
         * insertOrIgnore handles a concurrent initialization attempt.
         */
        WarehouseStock::query()->insertOrIgnore([
            'warehouse_id' => $toWarehouseId,
            'product_id' => $productId,
            'quantity' => 0,
            'reserved_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        /*
         * Lock both records in warehouse ID order to reduce deadlock
         * risk when two transfers involve the same pair of warehouses.
         */
        $stocks = WarehouseStock::query()
            ->where('product_id', $productId)
            ->whereIn('warehouse_id', $warehouseIds)
            ->orderBy('warehouse_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('warehouse_id');

        $sourceStock = $stocks->get($fromWarehouseId);

        if (! $sourceStock instanceof WarehouseStock) {
            throw ValidationException::withMessages([
                "items.{$itemIndex}.quantity" => 'No stock balance exists for the selected source warehouse and product.',
            ]);
        }

        $destinationStock = $stocks->get($toWarehouseId);

        if (! $destinationStock instanceof WarehouseStock) {
            throw ValidationException::withMessages([
                "items.{$itemIndex}.quantity" => 'Unable to initialize the destination warehouse stock balance.',
            ]);
        }

        return [
            $sourceStock,
            $destinationStock,
        ];
    }

    /**
     * Validate a transfer quantity.
     */
    private function validateQuantity(
        float $quantity,
        int $itemIndex
    ): void {
        if (! is_finite($quantity) || $quantity <= 0) {
            throw ValidationException::withMessages([
                "items.{$itemIndex}.quantity" => 'The transfer quantity must be greater than zero.',
            ]);
        }
    }

    /**
     * Ensure the source warehouse retains all reserved stock.
     */
    private function ensureSourceStockCanSettle(
        float $balanceAfter,
        float $reservedQuantity,
        int $itemIndex
    ): void {
        if ($balanceAfter < 0) {
            throw ValidationException::withMessages([
                "items.{$itemIndex}.quantity" => 'Source stock quantity cannot be reduced below zero.',
            ]);
        }

        if ($balanceAfter < $reservedQuantity) {
            throw ValidationException::withMessages([
                "items.{$itemIndex}.quantity" => 'Source stock quantity cannot be lower than reserved quantity.',
            ]);
        }
    }

    /**
     * Build audit information for a stock transfer.
     *
     * @return array<string, mixed>
     */
    private function auditValues(StockTransfer $stockTransfer): array
    {
        return [
            'stock_transfer_id' => $stockTransfer->id,
            'reference_no' => $stockTransfer->document_no,
            'source_warehouse_id' => $stockTransfer->from_warehouse_id,
            'source_warehouse_name' => $stockTransfer->fromWarehouse?->name,
            'destination_warehouse_id' => $stockTransfer->to_warehouse_id,
            'destination_warehouse_name' => $stockTransfer->toWarehouse?->name,
            'transfer_date' => $stockTransfer->transfer_date?->toDateString(),
            'total_items' => $stockTransfer->items->count(),
            'total_quantity' => $this->formatQuantity(
                (float) $stockTransfer->items->sum(
                    fn ($item): float => (float) $item->quantity
                )
            ),
            'remarks' => $stockTransfer->remarks,
            'items' => $stockTransfer->items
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
     * Format a quantity to four decimal places.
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
