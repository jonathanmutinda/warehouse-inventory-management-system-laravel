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
        Schema::create('stock_outs', function (Blueprint $table) {
            $table->id();

            // Stock-out document identification
            $table->string('document_no', 50)->unique();

            // Warehouse releasing the stock
            $table->foreignId('warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            // Stock-out date
            $table->date('stock_date');

            // Document lifecycle
            $table->string('status', 20)->default('draft');

            // Additional information
            $table->text('remarks')->nullable();

            // User who created the document
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Reporting and filtering indexes
            $table->index(['warehouse_id', 'stock_date']);
            $table->index(['status', 'stock_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_outs');
    }
};
