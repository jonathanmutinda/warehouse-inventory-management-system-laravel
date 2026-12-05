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
        Schema::create('stock_in_items', function (Blueprint $table) {
            $table->id();

            // Parent stock-in document
            $table->foreignId('stock_in_id')
                ->constrained('stock_ins')
                ->cascadeOnDelete();

            // Product received
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            // Quantity received
            $table->decimal('quantity', 15, 4);

            // Optional item-level remarks
            $table->text('remarks')->nullable();

            $table->timestamps();

            // Reporting and lookup indexes
            $table->index(['stock_in_id', 'product_id']);
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_in_items');
    }
};
