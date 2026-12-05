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
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();

            // Transfer identification
            $table->string('document_no', 50)->unique();

            // Source and destination warehouses
            $table->foreignId('from_warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            $table->foreignId('to_warehouse_id')
                ->constrained('warehouses')
                ->restrictOnDelete();

            // Transfer information
            $table->date('transfer_date');

            // Transfer lifecycle
            $table->string('status', 20)->default('draft');

            $table->text('remarks')->nullable();

            // User who created the transfer
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Reporting and filtering indexes
            $table->index(['from_warehouse_id', 'transfer_date']);
            $table->index(['to_warehouse_id', 'transfer_date']);
            $table->index(['status', 'transfer_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};
