<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('warehouse_stocks', function (Blueprint $table) {
            $table->id();

            // Warehouse holding the stock
            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            // Product being stocked
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            // Current physical stock quantity
            $table->decimal('quantity', 15, 4)->default(0);

            // Quantity reserved for pending operations
            $table->decimal('reserved_quantity', 15, 4)->default(0);

            $table->timestamps();

            // One stock balance per product per warehouse
            $table->unique(
                ['warehouse_id', 'product_id'],
                'warehouse_product_stock_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warehouse_stocks');
    }
};
