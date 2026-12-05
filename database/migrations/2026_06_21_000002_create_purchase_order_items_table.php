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
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();

            // Parent purchase order
            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')
                ->cascadeOnDelete();

            // Product being ordered
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            // Ordered and received quantities
            $table->decimal('quantity', 15, 4);
            $table->decimal('received_quantity', 15, 4)->default(0);

            // Purchase pricing
            $table->decimal('unit_cost', 15, 2);
            $table->decimal('line_total', 15, 2);

            // Additional item information
            $table->text('notes')->nullable();

            $table->timestamps();

            // One consolidated product line per purchase order
            $table->unique(
                ['purchase_order_id', 'product_id'],
                'purchase_order_product_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
    }
};
