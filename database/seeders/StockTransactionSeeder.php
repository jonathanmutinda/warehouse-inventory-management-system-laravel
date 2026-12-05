<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Product;
use App\Models\StockIn;
use App\Models\StockMovement;
use App\Models\StockOut;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockTransactionSeeder extends Seeder
{
    private const STOCK_IN_COUNT = 10;

    private const STOCK_OUT_COUNT = 8;

    private const STOCK_TRANSFER_COUNT = 6;

    public function run(): void
    {
        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $user = User::query()->orderBy('id')->first();

        if ($warehouses->count() < 2) {
            throw new RuntimeException(
                'At least two active warehouses are required to seed stock transactions.'
            );
        }

        if ($products->count() < 2) {
            throw new RuntimeException(
                'At least two active products are required to seed stock transactions.'
            );
        }

        if (!$user) {
            throw new RuntimeException(
                'At least one user is required to seed stock transactions.'
            );
        }

        DB::transaction(function () use ($warehouses, $products, $user): void {
            $this->seedStockIns($warehouses, $products, $user);

            $this->seedStockOuts($warehouses, $products, $user);

            $this->seedStockTransfers($warehouses, $products, $user);
        });

        $this->command?->info('Stock transaction records seeded successfully.');
    }

    /**
     * Seed stock-in transactions.
     */
    private function seedStockIns(
        Collection $warehouses,
        Collection $products,
        User $user
    ): void {
        for ($i = 0; $i < self::STOCK_IN_COUNT; $i++) {
            $documentNo = sprintf('SEED-SI-%04d', $i + 1);

            if (StockIn::query()->where('document_no', $documentNo)->exists()) {
                continue;
            }

            $warehouse = $warehouses->get($i % $warehouses->count());

            DB::transaction(function () use (
                $i,
                $documentNo,
                $warehouse,
                $products,
                $user
            ): void {
                $stockIn = StockIn::query()->create([
                    'document_no' => $documentNo,
                    'warehouse_id' => $warehouse->id,
                    'stock_date' => now()->subDays($i)->toDateString(),
                    'remarks' => 'Sample seeded stock-in transaction.',
                    'created_by' => $user->id,
                ]);

                $selectedProducts = $this->selectProducts($products, $i);

                foreach ($selectedProducts as $index => $product) {
                    $quantity = 20 + (($i + $index) * 5);

                    $stock = $this->getOrCreateStock(
                        (int) $warehouse->id,
                        (int) $product->id
                    );

                    $stock = WarehouseStock::query()
                        ->whereKey($stock->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $stock->quantity += $quantity;
                    $stock->save();

                    $stockIn->items()->create([
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'remarks' => 'Sample stock-in item.',
                    ]);

                    $this->createMovement([
                        'warehouse_id' => $warehouse->id,
                        'product_id' => $product->id,
                        'movement_type' => 'stock_in',
                        'quantity' => $quantity,
                        'balance_after' => $stock->quantity,
                        'reference_type' => StockIn::class,
                        'reference_id' => $stockIn->id,
                        'remarks' => 'Stock received through seeded stock-in.',
                        'created_by' => $user->id,
                    ]);
                }
            });
        }
    }

    /**
     * Seed stock-out transactions.
     */
    private function seedStockOuts(
        Collection $warehouses,
        Collection $products,
        User $user
    ): void {
        for ($i = 0; $i < self::STOCK_OUT_COUNT; $i++) {
            $documentNo = sprintf('SEED-SO-%04d', $i + 1);

            if (StockOut::query()->where('document_no', $documentNo)->exists()) {
                continue;
            }

            $warehouse = $warehouses->get($i % $warehouses->count());

            DB::transaction(function () use (
                $i,
                $documentNo,
                $warehouse,
                $products,
                $user
            ): void {
                $stockOut = StockOut::query()->create([
                    'document_no' => $documentNo,
                    'warehouse_id' => $warehouse->id,
                    'stock_date' => now()->subDays($i)->toDateString(),
                    'remarks' => 'Sample seeded stock-out transaction.',
                    'created_by' => $user->id,
                ]);

                $selectedProducts = $this->selectProducts($products, $i + 2);

                $itemsCreated = 0;

                foreach ($selectedProducts as $index => $product) {
                    $quantity = 2 + (($i + $index) % 5);

                    $stock = WarehouseStock::query()
                        ->where('warehouse_id', $warehouse->id)
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        continue;
                    }

                    $availableQuantity = (float) $stock->quantity
                        - (float) $stock->reserved_quantity;

                    if ($availableQuantity < $quantity) {
                        continue;
                    }

                    $stock->quantity -= $quantity;
                    $stock->save();

                    $stockOut->items()->create([
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'remarks' => 'Sample stock-out item.',
                    ]);

                    $this->createMovement([
                        'warehouse_id' => $warehouse->id,
                        'product_id' => $product->id,
                        'movement_type' => 'stock_out',
                        'quantity' => $quantity,
                        'balance_after' => $stock->quantity,
                        'reference_type' => StockOut::class,
                        'reference_id' => $stockOut->id,
                        'remarks' => 'Stock issued through seeded stock-out.',
                        'created_by' => $user->id,
                    ]);

                    $itemsCreated++;
                }

                if ($itemsCreated === 0) {
                    $stockOut->delete();
                }
            });
        }
    }

    /**
     * Seed stock-transfer transactions.
     */
    private function seedStockTransfers(
        Collection $warehouses,
        Collection $products,
        User $user
    ): void {
        $warehouseCount = $warehouses->count();

        for ($i = 0; $i < self::STOCK_TRANSFER_COUNT; $i++) {
            $documentNo = sprintf('SEED-ST-%04d', $i + 1);

            if (StockTransfer::query()->where('document_no', $documentNo)->exists()) {
                continue;
            }

            $fromWarehouse = $warehouses->get($i % $warehouseCount);

            $toWarehouse = $warehouses->get(($i + 1) % $warehouseCount);

            DB::transaction(function () use (
                $i,
                $documentNo,
                $fromWarehouse,
                $toWarehouse,
                $products,
                $user
            ): void {
                $transfer = StockTransfer::query()->create([
                    'document_no' => $documentNo,
                    'from_warehouse_id' => $fromWarehouse->id,
                    'to_warehouse_id' => $toWarehouse->id,
                    'transfer_date' => now()->subDays($i)->toDateString(),
                    'remarks' => 'Sample seeded stock transfer.',
                    'created_by' => $user->id,
                ]);

                $selectedProducts = $this->selectProducts($products, $i + 4);

                $itemsCreated = 0;

                foreach ($selectedProducts as $product) {
                    $quantity = 1 + ($i % 4);

                    $sourceStock = $this->getOrCreateStock(
                        (int) $fromWarehouse->id,
                        (int) $product->id
                    );

                    $destinationStock = $this->getOrCreateStock(
                        (int) $toWarehouse->id,
                        (int) $product->id
                    );

                    // Lock both warehouse stock records in a consistent order.
                    $lockedStocks = WarehouseStock::query()
                        ->where('product_id', $product->id)
                        ->whereIn('warehouse_id', [
                            $fromWarehouse->id,
                            $toWarehouse->id,
                        ])
                        ->orderBy('warehouse_id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('warehouse_id');

                    $sourceStock = $lockedStocks->get($fromWarehouse->id);
                    $destinationStock = $lockedStocks->get($toWarehouse->id);

                    if (!$sourceStock || !$destinationStock) {
                        continue;
                    }

                    $availableQuantity = (float) $sourceStock->quantity
                        - (float) $sourceStock->reserved_quantity;

                    if ($availableQuantity < $quantity) {
                        continue;
                    }

                    $sourceStock->quantity -= $quantity;
                    $sourceStock->save();

                    $destinationStock->quantity += $quantity;
                    $destinationStock->save();

                    $transfer->items()->create([
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'remarks' => 'Sample stock-transfer item.',
                    ]);

                    $this->createMovement([
                        'warehouse_id' => $fromWarehouse->id,
                        'product_id' => $product->id,
                        'movement_type' => 'transfer_out',
                        'quantity' => $quantity,
                        'balance_after' => $sourceStock->quantity,
                        'reference_type' => StockTransfer::class,
                        'reference_id' => $transfer->id,
                        'remarks' => 'Stock transferred out.',
                        'created_by' => $user->id,
                    ]);

                    $this->createMovement([
                        'warehouse_id' => $toWarehouse->id,
                        'product_id' => $product->id,
                        'movement_type' => 'transfer_in',
                        'quantity' => $quantity,
                        'balance_after' => $destinationStock->quantity,
                        'reference_type' => StockTransfer::class,
                        'reference_id' => $transfer->id,
                        'remarks' => 'Stock received from another warehouse.',
                        'created_by' => $user->id,
                    ]);

                    $itemsCreated++;
                }

                if ($itemsCreated === 0) {
                    $transfer->delete();
                }
            });
        }
    }

    /**
     * Get an existing warehouse stock record or create one.
     */
    private function getOrCreateStock(
        int $warehouseId,
        int $productId
    ): WarehouseStock {
        return WarehouseStock::query()->firstOrCreate(
            [
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
            ],
            [
                'quantity' => 0,
                'reserved_quantity' => 0,
            ]
        );
    }

    /**
     * Create a stock movement using the actual database columns.
     */
    private function createMovement(array $data): StockMovement
    {
        return StockMovement::query()->forceCreate($data);
    }

    /**
     * Select two distinct products.
     *
     * Returns an Eloquent Collection, not a Support Collection.
     */
    private function selectProducts(
        Collection $products,
        int $offset
    ): Collection {
        $products = $products->values();

        $count = $products->count();

        if ($count < 2) {
            throw new RuntimeException(
                'At least two products are required to seed stock transactions.'
            );
        }

        $firstIndex = $offset % $count;

        $secondIndex = ($offset + 1) % $count;

        return new Collection([
            $products->get($firstIndex),
            $products->get($secondIndex),
        ]);
    }
}
