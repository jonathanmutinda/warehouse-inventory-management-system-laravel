<?php

declare(strict_types=1);

namespace App\Services\PurchaseOrder;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\WarehouseStock;
use App\Services\Audit\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    private const PO_NUMBER_ATTEMPTS = 25;

    private const DEFAULT_PER_PAGE = 10;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * Retrieve paginated purchase orders.
     *
     * @param array{
     *     status?: string|null,
     *     supplier_id?: int|string|null,
     *     warehouse_id?: int|string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * } $filters
     */
    public function paginate(
        array $filters = [],
        int $perPage = self::DEFAULT_PER_PAGE
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        $query = PurchaseOrder::query()
            ->with([
                'supplier',
                'warehouse',
                'createdBy',
            ])
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status) => $query->where(
                    'status',
                    $status
                )
            )
            ->when(
                $filters['supplier_id'] ?? null,
                fn (Builder $query, int|string $supplierId) => $query->where(
                    'supplier_id',
                    $supplierId
                )
            )
            ->when(
                $filters['warehouse_id'] ?? null,
                fn (Builder $query, int|string $warehouseId) => $query->where(
                    'warehouse_id',
                    $warehouseId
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

        return $query
            ->paginate($perPage)
            ->appends($this->filledFilters($filters));
    }

    /**
     * Create a new draft purchase order.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data, User $user): PurchaseOrder
    {
        $purchaseOrder = DB::transaction(function () use (
            $data,
            $user
        ): PurchaseOrder {
            $totals = $this->calculateTotals(
                $data['items'] ?? [],
                $data
            );

            $purchaseOrder = PurchaseOrder::query()->create([
                'po_number' => $this->generatePoNumber(),
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'status' => PurchaseOrder::STATUS_DRAFT,
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'subtotal' => $totals['header']['subtotal'],
                'discount_amount' => $totals['header']['discount_amount'],
                'tax_amount' => $totals['header']['tax_amount'],
                'shipping_amount' => $totals['header']['shipping_amount'],
                'total_amount' => $totals['header']['total_amount'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $this->replaceItems(
                $purchaseOrder,
                $totals['items']
            );

            return $this->loadPurchaseOrder($purchaseOrder);
        }, 3);

        $this->auditLogService->record(
            event: 'created',
            module: 'purchase_orders',
            auditable: $purchaseOrder,
            description: sprintf(
                'Purchase order "%s" was created.',
                $purchaseOrder->po_number
            ),
            newValues: $this->auditValues($purchaseOrder),
            metadata: $this->auditMetadata($purchaseOrder),
        );

        return $purchaseOrder;
    }

    /**
     * Update a draft purchase order.
     *
     * @param array<string, mixed> $data
     */
    public function update(
        PurchaseOrder $purchaseOrder,
        array $data
    ): PurchaseOrder {
        $result = DB::transaction(function () use (
            $purchaseOrder,
            $data
        ): array {
            $lockedPurchaseOrder = $this->lockedPurchaseOrder(
                $purchaseOrder
            );

            if (! $lockedPurchaseOrder->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft purchase orders can be updated.',
                ]);
            }

            $oldValues = $this->auditValues(
                $this->loadPurchaseOrder($lockedPurchaseOrder)
            );

            $totals = $this->calculateTotals(
                $data['items'] ?? [],
                $data
            );

            $lockedPurchaseOrder->update([
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'subtotal' => $totals['header']['subtotal'],
                'discount_amount' => $totals['header']['discount_amount'],
                'tax_amount' => $totals['header']['tax_amount'],
                'shipping_amount' => $totals['header']['shipping_amount'],
                'total_amount' => $totals['header']['total_amount'],
                'notes' => $data['notes'] ?? null,
            ]);

            $this->replaceItems(
                $lockedPurchaseOrder,
                $totals['items']
            );

            $updatedPurchaseOrder = $this->loadPurchaseOrder(
                $lockedPurchaseOrder
            );

            [$changedOldValues, $changedNewValues] =
                $this->changedAuditValues(
                    $oldValues,
                    $this->auditValues($updatedPurchaseOrder)
                );

            return [
                'purchase_order' => $updatedPurchaseOrder,
                'old_values' => $changedOldValues,
                'new_values' => $changedNewValues,
            ];
        }, 3);

        /** @var PurchaseOrder $updatedPurchaseOrder */
        $updatedPurchaseOrder = $result['purchase_order'];

        if ($result['new_values'] !== []) {
            $this->auditLogService->record(
                event: 'updated',
                module: 'purchase_orders',
                auditable: $updatedPurchaseOrder,
                description: sprintf(
                    'Purchase order "%s" was updated.',
                    $updatedPurchaseOrder->po_number
                ),
                oldValues: $result['old_values'],
                newValues: $result['new_values'],
                metadata: $this->auditMetadata($updatedPurchaseOrder),
            );
        }

        return $updatedPurchaseOrder;
    }

    /**
     * Approve a draft purchase order.
     */
    public function approve(
        PurchaseOrder $purchaseOrder,
        User $user
    ): PurchaseOrder {
        $result = DB::transaction(function () use (
            $purchaseOrder,
            $user
        ): array {
            $lockedPurchaseOrder = $this->lockedPurchaseOrder(
                $purchaseOrder
            );

            if (! $lockedPurchaseOrder->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft purchase orders can be approved.',
                ]);
            }

            $oldValues = [
                'status' => $lockedPurchaseOrder->status,
            ];

            $lockedPurchaseOrder->update([
                'status' => PurchaseOrder::STATUS_APPROVED,
                'approved_at' => now(),
                'approved_by' => $user->id,
            ]);

            $approvedPurchaseOrder = $this->loadPurchaseOrder(
                $lockedPurchaseOrder
            );

            return [
                'purchase_order' => $approvedPurchaseOrder,
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => $approvedPurchaseOrder->status,
                    'approved_at' => $approvedPurchaseOrder->approved_at?->toDateTimeString(),
                    'approved_by' => $approvedPurchaseOrder->approved_by,
                ],
            ];
        }, 3);

        /** @var PurchaseOrder $approvedPurchaseOrder */
        $approvedPurchaseOrder = $result['purchase_order'];

        $this->auditLogService->record(
            event: 'approved',
            module: 'purchase_orders',
            auditable: $approvedPurchaseOrder,
            description: sprintf(
                'Purchase order "%s" was approved.',
                $approvedPurchaseOrder->po_number
            ),
            oldValues: $result['old_values'],
            newValues: $result['new_values'],
            metadata: $this->auditMetadata($approvedPurchaseOrder),
        );

        return $approvedPurchaseOrder;
    }

    /**
     * Cancel a draft or approved purchase order.
     */
    public function cancel(
        PurchaseOrder $purchaseOrder,
        User $user,
        ?string $notes = null
    ): PurchaseOrder {
        $result = DB::transaction(function () use (
            $purchaseOrder,
            $user,
            $notes
        ): array {
            $lockedPurchaseOrder = $this->lockedPurchaseOrder(
                $purchaseOrder
            );

            if (
                ! $lockedPurchaseOrder->isDraft()
                && ! $lockedPurchaseOrder->isApproved()
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft or approved purchase orders can be cancelled.',
                ]);
            }

            $oldValues = [
                'status' => $lockedPurchaseOrder->status,
                'notes' => $lockedPurchaseOrder->notes,
            ];

            $updateData = [
                'status' => PurchaseOrder::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
            ];

            $cancellationNotes = trim((string) $notes);

            if ($cancellationNotes !== '') {
                $updateData['notes'] = $this->appendCancellationNote(
                    $lockedPurchaseOrder->notes,
                    $cancellationNotes
                );
            }

            $lockedPurchaseOrder->update($updateData);

            $cancelledPurchaseOrder = $this->loadPurchaseOrder(
                $lockedPurchaseOrder
            );

            return [
                'purchase_order' => $cancelledPurchaseOrder,
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => $cancelledPurchaseOrder->status,
                    'cancelled_at' => $cancelledPurchaseOrder->cancelled_at?->toDateTimeString(),
                    'cancelled_by' => $cancelledPurchaseOrder->cancelled_by,
                    'notes' => $cancelledPurchaseOrder->notes,
                ],
            ];
        }, 3);

        /** @var PurchaseOrder $cancelledPurchaseOrder */
        $cancelledPurchaseOrder = $result['purchase_order'];

        $this->auditLogService->record(
            event: 'cancelled',
            module: 'purchase_orders',
            auditable: $cancelledPurchaseOrder,
            description: sprintf(
                'Purchase order "%s" was cancelled.',
                $cancelledPurchaseOrder->po_number
            ),
            oldValues: $result['old_values'],
            newValues: $result['new_values'],
            metadata: $this->auditMetadata($cancelledPurchaseOrder),
        );

        return $cancelledPurchaseOrder;
    }

    /**
     * Receive outstanding quantities from an approved purchase order.
     *
     * @param array{
     *     items?: list<array{
     *         purchase_order_item_id: int|string,
     *         received_quantity?: int|float|string|null
     *     }>,
     *     notes?: string|null
     * } $data
     */
    public function receive(
        PurchaseOrder $purchaseOrder,
        array $data,
        User $user
    ): PurchaseOrder {
        $result = DB::transaction(function () use (
            $purchaseOrder,
            $data,
            $user
        ): array {
            $lockedPurchaseOrder = $this->lockedPurchaseOrder(
                $purchaseOrder
            );

            if (
                ! $lockedPurchaseOrder->isApproved()
                && ! $lockedPurchaseOrder->isPartiallyReceived()
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Only approved or partially received purchase orders can be received.',
                ]);
            }

            $receiveQuantities = $this->receiveQuantities(
                $data['items'] ?? []
            );

            $lockedItems = PurchaseOrderItem::query()
                ->with('product')
                ->where('purchase_order_id', $lockedPurchaseOrder->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach (array_keys($receiveQuantities) as $itemId) {
                if (! $lockedItems->has($itemId)) {
                    throw ValidationException::withMessages([
                        'items' => 'All receive items must belong to this purchase order.',
                    ]);
                }
            }

            $positiveReceiveQuantities = array_filter(
                $receiveQuantities,
                static fn (float $quantity): bool => $quantity > 0
            );

            if ($positiveReceiveQuantities === []) {
                throw ValidationException::withMessages([
                    'items' => 'At least one item must have a received quantity greater than zero.',
                ]);
            }

            /*
             * Lock stock records in product ID order.
             * This reduces deadlock risk when concurrent purchase orders
             * receive products that overlap.
             */
            uksort(
                $positiveReceiveQuantities,
                static function (
                    int|string $left,
                    int|string $right
                ) use ($lockedItems): int {
                    $leftProductId = (int) $lockedItems->get($left)->product_id;
                    $rightProductId = (int) $lockedItems->get($right)->product_id;

                    return ($leftProductId <=> $rightProductId)
                        ?: ((int) $left <=> (int) $right);
                }
            );

            $oldValues = [
                'status' => $lockedPurchaseOrder->status,
                'items' => $this->receivingItemsBeforeValues(
                    $lockedItems,
                    $positiveReceiveQuantities
                ),
            ];

            $receivedItems = [];
            $movementIds = [];
            $totalReceivedNow = 0.0;

            foreach (
                $positiveReceiveQuantities as $purchaseOrderItemId => $receivedQuantity
            ) {
                /** @var PurchaseOrderItem $item */
                $item = $lockedItems->get($purchaseOrderItemId);

                $remainingQuantity = round(
                    (float) $item->quantity - (float) $item->received_quantity,
                    3
                );

                if ($receivedQuantity > $remainingQuantity) {
                    throw ValidationException::withMessages([
                        'items' => 'Received quantity cannot exceed remaining quantity.',
                    ]);
                }

                $receivedQuantityBefore = (float) $item->received_quantity;

                $newReceivedQuantity = round(
                    $receivedQuantityBefore + $receivedQuantity,
                    3
                );

                $item->update([
                    'received_quantity' => $newReceivedQuantity,
                ]);

                $totalReceivedNow = round(
                    $totalReceivedNow + $receivedQuantity,
                    3
                );

                $stock = $this->lockedWarehouseStock(
                    (int) $lockedPurchaseOrder->warehouse_id,
                    (int) $item->product_id
                );

                $balanceAfter = round(
                    (float) $stock->quantity + $receivedQuantity,
                    4
                );

                $stock->update([
                    'quantity' => $balanceAfter,
                ]);

                $stockMovement = StockMovement::query()->create([
                    'warehouse_id' => $lockedPurchaseOrder->warehouse_id,
                    'product_id' => $item->product_id,
                    'movement_type' => 'purchase_in',
                    'quantity' => $receivedQuantity,
                    'balance_after' => $balanceAfter,
                    'reference_type' => PurchaseOrder::class,
                    'reference_id' => $lockedPurchaseOrder->id,
                    'remarks' => 'Purchase order received: ' . $lockedPurchaseOrder->po_number,
                    'created_by' => $user->id,
                ]);

                $movementIds[] = $stockMovement->id;

                $receivedItems[] = [
                    'purchase_order_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name,
                    'ordered_quantity' => $item->quantity,
                    'received_quantity_before' => $this->formatQuantity(
                        $receivedQuantityBefore
                    ),
                    'received_now' => $this->formatQuantity(
                        $receivedQuantity
                    ),
                    'received_quantity_after' => $this->formatQuantity(
                        $newReceivedQuantity
                    ),
                ];
            }

            $updateData = [
                'status' => $lockedItems->every(
                    static fn (PurchaseOrderItem $item): bool =>
                        round((float) $item->received_quantity, 3)
                        >= round((float) $item->quantity, 3)
                )
                    ? PurchaseOrder::STATUS_RECEIVED
                    : PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            ];

            if ($updateData['status'] === PurchaseOrder::STATUS_RECEIVED) {
                $updateData['received_at'] = now();
                $updateData['received_by'] = $user->id;
            }

            $receivingNotes = trim((string) ($data['notes'] ?? ''));

            if ($receivingNotes !== '') {
                $updateData['notes'] = $this->appendReceivingNote(
                    $lockedPurchaseOrder->notes,
                    $receivingNotes
                );
            }

            $lockedPurchaseOrder->update($updateData);

            $receivedPurchaseOrder = $this->loadPurchaseOrder(
                $lockedPurchaseOrder
            );

            $newValues = [
                'status' => $receivedPurchaseOrder->status,
                'items' => $receivedItems,
                'total_received_now' => $this->formatQuantity(
                    $totalReceivedNow
                ),
            ];

            if ($receivedPurchaseOrder->received_at !== null) {
                $newValues['received_at'] =
                    $receivedPurchaseOrder->received_at->toDateTimeString();
            }

            if ($receivedPurchaseOrder->received_by !== null) {
                $newValues['received_by'] =
                    $receivedPurchaseOrder->received_by;
            }

            if ($receivingNotes !== '') {
                $newValues['receiving_notes'] = $receivingNotes;
            }

            return [
                'purchase_order' => $receivedPurchaseOrder,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'metadata' => array_merge(
                    $this->auditMetadata($receivedPurchaseOrder),
                    [
                        'movement_ids' => $movementIds,
                    ]
                ),
            ];
        }, 3);

        /** @var PurchaseOrder $receivedPurchaseOrder */
        $receivedPurchaseOrder = $result['purchase_order'];

        $this->auditLogService->record(
            event: 'received',
            module: 'purchase_orders',
            auditable: $receivedPurchaseOrder,
            description: sprintf(
                'Purchase order "%s" was received.',
                $receivedPurchaseOrder->po_number
            ),
            oldValues: $result['old_values'],
            newValues: $result['new_values'],
            metadata: $result['metadata'],
        );

        return $receivedPurchaseOrder;
    }

    /**
     * Delete a draft or cancelled purchase order.
     */
    public function delete(PurchaseOrder $purchaseOrder): void
    {
        $result = DB::transaction(function () use (
            $purchaseOrder
        ): array {
            $lockedPurchaseOrder = $this->lockedPurchaseOrder(
                $purchaseOrder
            );

            if (
                ! $lockedPurchaseOrder->isDraft()
                && ! $lockedPurchaseOrder->isCancelled()
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft or cancelled purchase orders can be deleted.',
                ]);
            }

            $loadedPurchaseOrder = $this->loadPurchaseOrder(
                $lockedPurchaseOrder
            );

            $oldValues = $this->auditValues($loadedPurchaseOrder);

            $lockedPurchaseOrder->delete();

            return [
                'purchase_order' => $loadedPurchaseOrder,
                'old_values' => $oldValues,
            ];
        }, 3);

        /** @var PurchaseOrder $deletedPurchaseOrder */
        $deletedPurchaseOrder = $result['purchase_order'];

        $this->auditLogService->record(
            event: 'deleted',
            module: 'purchase_orders',
            auditable: $deletedPurchaseOrder,
            description: sprintf(
                'Purchase order "%s" was deleted.',
                $deletedPurchaseOrder->po_number
            ),
            oldValues: $result['old_values'],
            metadata: $this->auditMetadata($deletedPurchaseOrder),
        );
    }

    /**
     * Generate a unique purchase order reference.
     *
     * Expected format: PO-YYYYMMDD-XXXX.
     */
    private function generatePoNumber(): string
    {
        for (
            $attempt = 1;
            $attempt <= self::PO_NUMBER_ATTEMPTS;
            $attempt++
        ) {
            $poNumber = 'PO-'
                . now()->format('Ymd')
                . '-'
                . Str::upper(Str::random(4));

            if (
                ! PurchaseOrder::withTrashed()
                    ->where('po_number', $poNumber)
                    ->exists()
            ) {
                return $poNumber;
            }
        }

        throw ValidationException::withMessages([
            'po_number' => 'Unable to generate a unique purchase order number.',
        ]);
    }

    /**
     * Calculate purchase order header totals and normalized item values.
     *
     * @param list<array<string, mixed>> $items
     * @param array<string, mixed> $data
     * @return array{
     *     header: array{
     *         subtotal: float,
     *         discount_amount: float,
     *         tax_amount: float,
     *         shipping_amount: float,
     *         total_amount: float
     *     },
     *     items: list<array<string, mixed>>
     * }
     */
    private function calculateTotals(
        array $items,
        array $data
    ): array {
        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'At least one purchase order item is required.',
            ]);
        }

        $subtotal = 0.0;
        $normalizedItems = [];

        foreach ($items as $index => $item) {
            $quantity = round(
                (float) ($item['quantity'] ?? 0),
                3
            );

            $unitCost = round(
                (float) ($item['unit_cost'] ?? 0),
                2
            );

            if (! is_finite($quantity) || $quantity <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'The ordered quantity must be greater than zero.',
                ]);
            }

            if (! is_finite($unitCost) || $unitCost < 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.unit_cost" => 'The unit cost cannot be negative.',
                ]);
            }

            $lineTotal = round(
                $quantity * $unitCost,
                2
            );

            $subtotal = round(
                $subtotal + $lineTotal,
                2
            );

            $normalizedItems[] = [
                'product_id' => (int) ($item['product_id'] ?? 0),
                'quantity' => $quantity,
                'received_quantity' => 0,
                'unit_cost' => $unitCost,
                'line_total' => $lineTotal,
                'notes' => $item['notes'] ?? null,
            ];
        }

        $discountAmount = round(
            (float) ($data['discount_amount'] ?? 0),
            2
        );

        $taxAmount = round(
            (float) ($data['tax_amount'] ?? 0),
            2
        );

        $shippingAmount = round(
            (float) ($data['shipping_amount'] ?? 0),
            2
        );

        foreach ([
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'shipping_amount' => $shippingAmount,
        ] as $field => $amount) {
            if (! is_finite($amount) || $amount < 0) {
                throw ValidationException::withMessages([
                    $field => 'The amount must be a valid non-negative value.',
                ]);
            }
        }

        $totalAmount = round(
            $subtotal
            - $discountAmount
            + $taxAmount
            + $shippingAmount,
            2
        );

        if ($totalAmount < 0) {
            throw ValidationException::withMessages([
                'total_amount' => 'Purchase order total cannot be negative.',
            ]);
        }

        return [
            'header' => [
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'shipping_amount' => $shippingAmount,
                'total_amount' => $totalAmount,
            ],
            'items' => $normalizedItems,
        ];
    }

    /**
     * Replace purchase order items.
     *
     * This operation is only used for draft purchase orders
     * and runs inside the surrounding transaction.
     *
     * @param list<array<string, mixed>> $items
     */
    private function replaceItems(
        PurchaseOrder $purchaseOrder,
        array $items
    ): void {
        $purchaseOrder->items()->delete();

        foreach ($items as $item) {
            PurchaseOrderItem::query()->create([
                'purchase_order_id' => $purchaseOrder->id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'received_quantity' => 0,
                'unit_cost' => $item['unit_cost'],
                'line_total' => $item['line_total'],
                'notes' => $item['notes'] ?? null,
            ]);
        }
    }

    /**
     * Load the purchase order relationships used by application views.
     */
    private function loadPurchaseOrder(
        PurchaseOrder $purchaseOrder
    ): PurchaseOrder {
        return $purchaseOrder->refresh()->load([
            'supplier',
            'warehouse',
            'items.product',
            'createdBy',
            'approvedBy',
            'receivedBy',
            'cancelledBy',
        ]);
    }

    /**
     * Retrieve a purchase order under a row lock.
     */
    private function lockedPurchaseOrder(
        PurchaseOrder $purchaseOrder
    ): PurchaseOrder {
        return PurchaseOrder::query()
            ->whereKey($purchaseOrder->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Retrieve or initialize a warehouse stock balance under a row lock.
     */
    private function lockedWarehouseStock(
        int $warehouseId,
        int $productId
    ): WarehouseStock {
        /*
         * The unique warehouse/product index prevents duplicate balances.
         * insertOrIgnore safely handles concurrent initialization attempts.
         */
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
     * Build purchase order audit information.
     *
     * @return array<string, mixed>
     */
    private function auditValues(
        PurchaseOrder $purchaseOrder
    ): array {
        $items = $purchaseOrder->items
            ->sortBy('product_id')
            ->values();

        return [
            'purchase_order_id' => $purchaseOrder->id,
            'reference_no' => $purchaseOrder->po_number,
            'supplier_id' => $purchaseOrder->supplier_id,
            'supplier_name' => $purchaseOrder->supplier?->name,
            'warehouse_id' => $purchaseOrder->warehouse_id,
            'warehouse_name' => $purchaseOrder->warehouse?->name,
            'order_date' => $purchaseOrder->order_date?->toDateString(),
            'expected_date' => $purchaseOrder->expected_date?->toDateString(),
            'status' => $purchaseOrder->status,
            'notes' => $purchaseOrder->notes,
            'subtotal' => $purchaseOrder->subtotal,
            'discount_amount' => $purchaseOrder->discount_amount,
            'tax_amount' => $purchaseOrder->tax_amount,
            'shipping_amount' => $purchaseOrder->shipping_amount,
            'total_amount' => $purchaseOrder->total_amount,
            'total_items' => $items->count(),
            'total_quantity' => $this->formatQuantity(
                (float) $items->sum(
                    fn (PurchaseOrderItem $item): float =>
                        (float) $item->quantity
                )
            ),
            'items' => $items
                ->map(fn (PurchaseOrderItem $item): array => [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name,
                    'quantity' => $item->quantity,
                    'received_quantity' => $item->received_quantity,
                    'unit_price' => $item->unit_cost,
                    'subtotal' => $item->line_total,
                    'notes' => $item->notes,
                ])
                ->all(),
        ];
    }

    /**
     * Build common audit metadata.
     *
     * @return array{model: string, purchase_order_id: int|null}
     */
    private function auditMetadata(
        PurchaseOrder $purchaseOrder
    ): array {
        return [
            'model' => 'purchase_order',
            'purchase_order_id' => $purchaseOrder->id,
        ];
    }

    /**
     * Identify changed audit values.
     *
     * @param array<string, mixed> $oldValues
     * @param array<string, mixed> $newValues
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function changedAuditValues(
        array $oldValues,
        array $newValues
    ): array {
        $changedOldValues = [];
        $changedNewValues = [];

        foreach ($newValues as $field => $newValue) {
            $oldValue = $oldValues[$field] ?? null;

            if ($oldValue === $newValue) {
                continue;
            }

            $changedOldValues[$field] = $oldValue;
            $changedNewValues[$field] = $newValue;
        }

        return [
            $changedOldValues,
            $changedNewValues,
        ];
    }

    /**
     * Format a quantity to three decimal places.
     */
    private function formatQuantity(float $quantity): string
    {
        return number_format($quantity, 3, '.', '');
    }

    /**
     * Capture item quantities before receiving.
     *
     * @param Collection<int, PurchaseOrderItem> $items
     * @param array<int, float> $receiveQuantities
     * @return list<array<string, mixed>>
     */
    private function receivingItemsBeforeValues(
        Collection $items,
        array $receiveQuantities
    ): array {
        $values = [];

        foreach (array_keys($receiveQuantities) as $itemId) {
            /** @var PurchaseOrderItem $item */
            $item = $items->get($itemId);

            $values[] = [
                'purchase_order_item_id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name,
                'ordered_quantity' => $item->quantity,
                'received_quantity_before' => $this->formatQuantity(
                    (float) $item->received_quantity
                ),
            ];
        }

        return $values;
    }

    /**
     * Normalize and aggregate received quantities by purchase order item.
     *
     * @param list<array{
     *     purchase_order_item_id: int|string,
     *     received_quantity?: int|float|string|null
     * }> $items
     * @return array<int, float>
     */
    private function receiveQuantities(array $items): array
    {
        $receiveQuantities = [];

        foreach ($items as $index => $item) {
            $purchaseOrderItemId = (int) $item['purchase_order_item_id'];

            $receivedQuantity = round(
                (float) ($item['received_quantity'] ?? 0),
                3
            );

            if ($purchaseOrderItemId < 1) {
                throw ValidationException::withMessages([
                    "items.{$index}.purchase_order_item_id" => 'The selected purchase order item is invalid.',
                ]);
            }

            if (
                ! is_finite($receivedQuantity)
                || $receivedQuantity < 0
            ) {
                throw ValidationException::withMessages([
                    "items.{$index}.received_quantity" => 'The received quantity must be a valid non-negative number.',
                ]);
            }

            $receiveQuantities[$purchaseOrderItemId] = round(
                ($receiveQuantities[$purchaseOrderItemId] ?? 0)
                + $receivedQuantity,
                3
            );
        }

        return $receiveQuantities;
    }

    /**
     * Append a timestamped receiving note.
     */
    private function appendReceivingNote(
        ?string $existingNotes,
        string $receivingNotes
    ): string {
        $note = '[Received ' . now()->format('Y-m-d H:i:s') . '] '
            . $receivingNotes;

        $existingNotes = trim((string) $existingNotes);

        if ($existingNotes === '') {
            return $note;
        }

        return $existingNotes . PHP_EOL . PHP_EOL . $note;
    }

    /**
     * Append a timestamped cancellation note.
     */
    private function appendCancellationNote(
        ?string $existingNotes,
        string $cancellationNotes
    ): string {
        $note = '[Cancelled ' . now()->format('Y-m-d H:i:s') . '] '
            . $cancellationNotes;

        $existingNotes = trim((string) $existingNotes);

        if ($existingNotes === '') {
            return $note;
        }

        return $existingNotes . PHP_EOL . PHP_EOL . $note;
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
