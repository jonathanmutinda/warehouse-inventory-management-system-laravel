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
        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();

            // Parent stock transfer
            $table->foreignId('stock_transfer_id')
                ->constrained('stock_transfers')
                ->cascadeOnDelete();

            // Product being transferred
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            // Transfer quantities
            $table->decimal('quantity', 15, 4);

            // Optional item-level remarks
            $table->text('remarks')->nullable();

            $table->timestamps();

            // Reporting and lookup indexes
            $table->index(['stock_transfer_id', 'product_id']);
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
    }
};
