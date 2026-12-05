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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            // Warehouse and product affected
            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            // Type of inventory movement
            $table->string('movement_type', 30);

            // Quantity involved in the movement
            $table->decimal('quantity', 15, 4);

            // Inventory balance immediately before and after movement
            $table->decimal('balance_before', 15, 4);
            $table->decimal('balance_after', 15, 4);

            // Reference to the originating transaction
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();

            // Additional information
            $table->text('remarks')->nullable();

            // User responsible for the movement
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Inventory reporting indexes
            $table->index(
                ['warehouse_id', 'product_id', 'created_at'],
                'stock_movements_warehouse_product_date_idx'
            );

            $table->index(
                ['movement_type', 'created_at'],
                'stock_movements_type_date_idx'
            );

            // Source transaction lookup
            $table->index(
                ['reference_type', 'reference_id'],
                'stock_movements_reference_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
