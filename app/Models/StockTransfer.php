<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransfer extends Model
{
    use HasFactory;

    /**
     * Attributes allowed for mass assignment.
     */
    protected $fillable = [
        'document_no',
        'from_warehouse_id',
        'to_warehouse_id',
        'transfer_date',
        'remarks',
        'created_by',
    ];

    /**
     * Attribute casting.
     */
    protected function casts(): array
    {
        return [
            'from_warehouse_id' => 'integer',
            'to_warehouse_id' => 'integer',
            'created_by' => 'integer',
            'transfer_date' => 'date',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Get the source warehouse.
     */
    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(
            Warehouse::class,
            'from_warehouse_id'
        );
    }

    /**
     * Get the destination warehouse.
     */
    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(
            Warehouse::class,
            'to_warehouse_id'
        );
    }

    /**
     * Get the user who created the transfer.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the items included in the transfer.
     */
    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Filter transfers by source warehouse.
     */
    public function scopeFromWarehouse(
        Builder $query,
        int $warehouseId
    ): Builder {
        return $query->where('from_warehouse_id', $warehouseId);
    }

    /**
     * Filter transfers by destination warehouse.
     */
    public function scopeToWarehouse(
        Builder $query,
        int $warehouseId
    ): Builder {
        return $query->where('to_warehouse_id', $warehouseId);
    }

    /**
     * Filter transfers involving a particular warehouse.
     */
    public function scopeInvolvingWarehouse(
        Builder $query,
        int $warehouseId
    ): Builder {
        return $query->where(function (Builder $query) use ($warehouseId) {
            $query->where('from_warehouse_id', $warehouseId)
                ->orWhere('to_warehouse_id', $warehouseId);
        });
    }

    /**
     * Filter transfers by creator.
     */
    public function scopeByCreator(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where('created_by', $userId);
    }

    /**
     * Filter transfers within a date range.
     */
    public function scopeBetweenDates(
        Builder $query,
        $startDate,
        $endDate
    ): Builder {
        return $query->whereBetween('transfer_date', [
            $startDate,
            $endDate,
        ]);
    }

    /**
     * Search transfers by document number.
     */
    public function scopeSearch(
        Builder $query,
        string $search
    ): Builder {
        return $query->where(
            'document_no',
            'like',
            "%{$search}%"
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic
    |--------------------------------------------------------------------------
    */

    /**
     * Check whether the transfer uses different warehouses.
     */
    public function hasDifferentWarehouses(): bool
    {
        return $this->from_warehouse_id !== $this->to_warehouse_id;
    }

    /**
     * Check whether the transfer contains items.
     */
    public function hasItems(): bool
    {
        return $this->items()->exists();
    }

    /**
     * Get the number of transfer items.
     */
    public function itemsCount(): int
    {
        return $this->items()->count();
    }

    /**
     * Get the total quantity being transferred.
     */
    public function totalQuantity(): float
    {
        return (float) $this->items()->sum('quantity');
    }
}
