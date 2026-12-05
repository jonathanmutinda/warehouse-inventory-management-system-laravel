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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // Warehouse isolation
            $table->foreignId('warehouse_id')
                ->nullable()
                ->constrained('warehouses')
                ->nullOnDelete();

            // User responsible for the activity
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Activity information
            $table->string('event', 100);
            $table->string('module', 100);
            $table->text('description')->nullable();

            // Record being audited
            $table->nullableMorphs('auditable');

            // Before and after changes
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            // Request information
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('url', 2048)->nullable();
            $table->string('method', 10)->nullable();

            // Additional contextual information
            $table->json('metadata')->nullable();

            $table->timestamps();

            // Reporting and filtering indexes
            $table->index(['warehouse_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['module', 'event']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
