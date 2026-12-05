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
        Schema::create('stock_out_items', function (Blueprint $table) {
            $table->id();

            // Parent stock-out document
            $table->foreignId('stock_out_id')
                ->constrained('stock_outs')
                ->cascadeOnDelete();

            // Product being issued
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            // Quantity issued
            $table->decimal('quantity', 15, 4);

            // Optional item-level remarks
            $table->text('remarks')->nullable();

            $table->timestamps();

            // Reporting and lookup indexes
            $table->index(['stock_out_id', 'product_id']);
            $table->index('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_out_items');
    }
};
