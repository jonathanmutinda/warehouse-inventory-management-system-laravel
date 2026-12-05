<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\Audit\AuditLogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentService
{
    public const MOVEMENT_OPENING_BALANCE = 'opening_balance';

    public const MOVEMENT_ADJUSTMENT_IN = 'adjustment_in';

    public const MOVEMENT_ADJUSTMENT_OUT = 'adjustment_out';

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * Create a stock adjustment and its corresponding stock movement.
     *
     * @param array{
     *     warehouse_id: int|string,
     *     product_id: int|string,
     *     movement_type: string,
     *     quantity: int|float|string,
     *     remarks?: string|null
     * } $data
     */
    public function create(array $data, int $createdBy): WarehouseStock
    {
        $warehouseId = (int) $data['warehouse_id'];
        $productId = (int) $data['product_id'];
        $movementType = (string) $data['movement_type'];
        $quantity = round((float) $data['quantity'], 4);

        $this->validateAdjustment($movementType, $quantity);

        $result = DB::transaction(function () use (
            $warehouseId,
            $productId,
            $movementType,
            $quantity,
            $data,
            $createdBy
        ): array {
            $stock = $this->lockedWarehouseStock(
                $warehouseId,
                $productId
            );

            $currentQuantity = round((float) $stock->quantity, 4);
            $reservedQuantity = round((float) $stock->reserved_quantity, 4);

            $balanceAfter = match ($movementType) {
                self::MOVEMENT_OPENING_BALANCE => $this->openingBalance(
                    $warehouseId,
                    $productId,
                    $quantity,
                    $reservedQuantity
                ),

                self::MOVEMENT_ADJUSTMENT_IN => $currentQuantity + $quantity,

                self::MOVEMENT_ADJUSTMENT_OUT => $currentQuantity - $quantity,

                default => throw ValidationException::withMessages([
                    'movement_type' => 'The selected movement type is invalid.',
                ]),
            };

            $balanceAfter = round($balanceAfter, 4);

            $this->ensureStockCanSettle(
                $balanceAfter,
                $reservedQuantity
            );

            $stock->update([
                'quantity' => $balanceAfter,
            ]);

            $movement = StockMovement::query()->create([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'movement_type' => $movementType,
                'quantity' => $quantity,
                'balance_after' => $balanceAfter,
                'reference_type' => null,
                'reference_id' => null,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $createdBy,
            ]);

            return [
                'stock' => $stock->refresh(),
                'movement' => $movement,
                'previous_quantity' => $currentQuantity,
                'new_quantity' => $balanceAfter,
            ];
        }, 3);

        /** @var WarehouseStock $stock */
        $stock = $result['stock'];

        /** @var StockMovement $movement */
        $movement = $result['movement'];

        $movement->loadMissing([
            'warehouse',
            'product',
        ]);

        $this->auditLogService->record(
            event: 'stock_adjusted',
            module: 'stock_adjustments',
            auditable: $movement,
            description: sprintf(
                'Stock adjustment was recorded for product "%s" in warehouse "%s".',
                $movement->product?->name ?? 'Unknown Product',
                $movement->warehouse?->name ?? 'Unknown Warehouse',
            ),
            newValues: [
                'warehouse_id' => $movement->warehouse_id,
                'warehouse_name' => $movement->warehouse?->name,
                'product_id' => $movement->product_id,
                'product_name' => $movement->product?->name,
                'movement_type' => $movement->movement_type,
                'quantity' => $movement->quantity,
                'previous_quantity' => $this->formatQuantity(
                    (float) $result['previous_quantity']
                ),
                'new_quantity' => $this->formatQuantity(
                    (float) $result['new_quantity']
                ),
                'remarks' => $movement->remarks,
            ],
            metadata: [
                'model' => 'stock_adjustment',
                'stock_movement_id' => $movement->id,
                'warehouse_stock_id' => $stock->id,
            ],
        );

        return $stock;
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
     * Retrieve active products with their related category and unit.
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
     * Validate the adjustment before starting the transaction.
     */
    private function validateAdjustment(
        string $movementType,
        float $quantity
    ): void {
        if (! in_array($movementType, [
            self::MOVEMENT_OPENING_BALANCE,
            self::MOVEMENT_ADJUSTMENT_IN,
            self::MOVEMENT_ADJUSTMENT_OUT,
        ], true)) {
            throw ValidationException::withMessages([
                'movement_type' => 'The selected movement type is invalid.',
            ]);
        }

        if (! is_finite($quantity) || $quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'The adjustment quantity must be greater than zero.',
            ]);
        }
    }

    /**
     * Retrieve or initialize a warehouse stock record under a row lock.
     *
     * The unique warehouse/product database constraint protects against
     * concurrent attempts to initialize the same stock record.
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
     * Validate and calculate the initial stock balance.
     */
    private function openingBalance(
        int $warehouseId,
        int $productId,
        float $quantity,
        float $reservedQuantity
    ): float {
        $hasExistingMovement = StockMovement::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->exists();

        if ($hasExistingMovement) {
            throw ValidationException::withMessages([
                'movement_type' => 'Opening balance can only be created before any stock movement exists for this warehouse and product.',
            ]);
        }

        if ($quantity < $reservedQuantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Stock quantity cannot be lower than reserved quantity.',
            ]);
        }

        return $quantity;
    }

    /**
     * Prevent adjustments from reducing physical stock below
     * zero or below the quantity already reserved.
     */
    private function ensureStockCanSettle(
        float $balanceAfter,
        float $reservedQuantity
    ): void {
        if ($balanceAfter < 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Stock quantity cannot be reduced below zero.',
            ]);
        }

        if ($balanceAfter < $reservedQuantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Stock quantity cannot be lower than reserved quantity.',
            ]);
        }
    }

    /**
     * Format stock quantities consistently to four decimal places.
     */
    private function formatQuantity(float $quantity): string
    {
        return number_format($quantity, 4, '.', '');
    }
}
