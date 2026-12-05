<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurchaseOrderSeeder extends Seeder
{
    private const PURCHASE_ORDER_COUNT = 15;

    private const ITEMS_PER_ORDER = 3;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $suppliers = Supplier::query()
            ->active()
            ->orderBy('id')
            ->get();

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $user = User::query()
            ->orderBy('id')
            ->first();

        if ($suppliers->isEmpty()) {
            throw new RuntimeException(
                'At least one active supplier is required.'
            );
        }

        if ($warehouses->isEmpty()) {
            throw new RuntimeException(
                'At least one active warehouse is required.'
            );
        }

        if ($products->isEmpty()) {
            throw new RuntimeException(
                'At least one active product is required.'
            );
        }

        if (!$user) {
            throw new RuntimeException(
                'At least one user is required to create purchase orders.'
            );
        }

        DB::transaction(function () use (
            $suppliers,
            $warehouses,
            $products,
            $user
        ): void {
            $this->seedPurchaseOrders(
                $suppliers,
                $warehouses,
                $products,
                $user
            );
        });

        $this->command?->info(
            'Purchase orders seeded successfully.'
        );
    }

    /**
     * Create sample purchase orders.
     */
    private function seedPurchaseOrders(
        Collection $suppliers,
        Collection $warehouses,
        Collection $products,
        User $user
    ): void {
        $statuses = [
            PurchaseOrder::STATUS_DRAFT,
            PurchaseOrder::STATUS_APPROVED,
            PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            PurchaseOrder::STATUS_RECEIVED,
            PurchaseOrder::STATUS_CANCELLED,
        ];

        for ($i = 0; $i < self::PURCHASE_ORDER_COUNT; $i++) {
            $poNumber = sprintf('SEED-PO-%04d', $i + 1);

            // Include soft-deleted orders when checking uniqueness.
            if (
                PurchaseOrder::withTrashed()
                    ->where('po_number', $poNumber)
                    ->exists()
            ) {
                continue;
            }

            $supplier = $suppliers->get(
                $i % $suppliers->count()
            );

            $warehouse = $warehouses->get(
                $i % $warehouses->count()
            );

            $status = $statuses[
                intdiv($i, 3)
            ];

            $orderDate = now()
                ->subDays($i * 3)
                ->startOfDay();

            $expectedDate = $orderDate->copy()
                ->addDays(7);

            $this->createPurchaseOrder(
                $poNumber,
                $supplier,
                $warehouse,
                $products,
                $user,
                $status,
                $orderDate,
                $expectedDate,
                $i
            );
        }
    }

    /**
     * Create one purchase order and its items.
     */
    private function createPurchaseOrder(
        string $poNumber,
        Supplier $supplier,
        Warehouse $warehouse,
        Collection $products,
        User $user,
        string $status,
        $orderDate,
        $expectedDate,
        int $index
    ): void {
        DB::transaction(function () use (
            $poNumber,
            $supplier,
            $warehouse,
            $products,
            $user,
            $status,
            $orderDate,
            $expectedDate,
            $index
        ): void {
            $selectedProducts = $this->selectProducts(
                $products,
                $index
            );

            $itemData = [];

            $subtotal = 0.00;

            foreach ($selectedProducts as $itemIndex => $product) {
                $quantity = 5 + (($index + $itemIndex) % 11);

                $unitCost = (float) $product->purchase_price;

                // Avoid creating zero-value sample purchase orders.
                if ($unitCost <= 0) {
                    $unitCost = 100.00;
                }

                $lineTotal = round(
                    $quantity * $unitCost,
                    2
                );

                $receivedQuantity = $this->receivedQuantity(
                    $status,
                    $quantity
                );

                $itemData[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'received_quantity' => $receivedQuantity,
                    'unit_cost' => $unitCost,
                    'line_total' => $lineTotal,
                    'notes' => 'Sample seeded purchase order item.',
                ];

                $subtotal += $lineTotal;
            }

            $subtotal = round($subtotal, 2);

            // No discount or tax policy has been specified.
            // Keep these amounts at zero rather than assuming a tax rate.
            $discountAmount = 0.00;
            $taxAmount = 0.00;
            $shippingAmount = 0.00;

            $totalAmount = round(
                $subtotal
                - $discountAmount
                + $taxAmount
                + $shippingAmount,
                2
            );

            $approvedAt = null;
            $approvedBy = null;

            $receivedAt = null;
            $receivedBy = null;

            $cancelledAt = null;
            $cancelledBy = null;

            if (in_array($status, [
                PurchaseOrder::STATUS_APPROVED,
                PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
                PurchaseOrder::STATUS_RECEIVED,
            ], true)) {
                $approvedAt = $orderDate->copy()->addDay();
                $approvedBy = $user->id;
            }

            if (in_array($status, [
                PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
                PurchaseOrder::STATUS_RECEIVED,
            ], true)) {
                $receivedAt = $orderDate->copy()->addDays(3);
                $receivedBy = $user->id;
            }

            if ($status === PurchaseOrder::STATUS_CANCELLED) {
                $cancelledAt = $orderDate->copy()->addDays(2);
                $cancelledBy = $user->id;
            }

            $purchaseOrder = PurchaseOrder::query()->create([
                'po_number' => $poNumber,
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
                'status' => $status,

                'order_date' => $orderDate->toDateString(),
                'expected_date' => $expectedDate->toDateString(),

                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'shipping_amount' => $shippingAmount,
                'total_amount' => $totalAmount,

                'notes' => 'Sample seeded purchase order for testing.',

                'approved_at' => $approvedAt,
                'approved_by' => $approvedBy,

                'received_at' => $receivedAt,
                'received_by' => $receivedBy,

                'cancelled_at' => $cancelledAt,
                'cancelled_by' => $cancelledBy,

                'created_by' => $user->id,
            ]);

            foreach ($itemData as $item) {
                $purchaseOrder->items()->create($item);
            }
        });
    }

    /**
     * Calculate received quantity according to order status.
     */
    private function receivedQuantity(
        string $status,
        int $quantity
    ): int {
        return match ($status) {
            PurchaseOrder::STATUS_RECEIVED => $quantity,

            PurchaseOrder::STATUS_PARTIALLY_RECEIVED =>
                max(1, (int) floor($quantity / 2)),

            default => 0,
        };
    }

    /**
     * Select unique products for a purchase order.
     */
    private function selectProducts(
        Collection $products,
        int $offset
    ): Collection {
        $products = $products->values();

        $productCount = $products->count();

        $itemCount = min(
            self::ITEMS_PER_ORDER,
            $productCount
        );

        $selectedProducts = [];

        for ($i = 0; $i < $itemCount; $i++) {
            $productIndex = ($offset + $i) % $productCount;

            $selectedProducts[] = $products->get($productIndex);
        }

        return new Collection($selectedProducts);
    }
}
