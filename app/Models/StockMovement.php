<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    /**
     * Attributes allowed for mass assignment.
     */
    protected $fillable = [
        'warehouse_id',
        'product_id',
        'movement_type',
        'quantity',
        'balance_after',
        'reference_type',
        'reference_id',
        'remarks',
        'created_by',
    ];

    /**
     * Attribute casting.
     */
    protected function casts(): array
    {
        return [
            'warehouse_id' => 'integer',
            'product_id' => 'integer',
            'reference_id' => 'integer',
            'created_by' => 'integer',
            'quantity' => 'decimal:4',
            'balance_after' => 'decimal:4',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Get the warehouse associated with the movement.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the product associated with the movement.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the user who recorded the movement.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Filter movements by warehouse.
     */
    public function scopeByWarehouse(
        Builder $query,
        int $warehouseId
    ): Builder {
        return $query->where('warehouse_id', $warehouseId);
    }

    /**
     * Filter movements by product.
     */
    public function scopeByProduct(
        Builder $query,
        int $productId
    ): Builder {
        return $query->where('product_id', $productId);
    }

    /**
     * Filter movements by movement type.
     */
    public function scopeByType(
        Builder $query,
        string $type
    ): Builder {
        return $query->where('movement_type', $type);
    }

    /**
     * Filter movements by creator.
     */
    public function scopeByCreator(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where('created_by', $userId);
    }

    /**
     * Filter movements within a date range.
     */
    public function scopeBetweenDates(
        Builder $query,
        $startDate,
        $endDate
    ): Builder {
        return $query->whereBetween('created_at', [
            $startDate,
            $endDate,
        ]);
    }

    /**
     * Filter movements by reference.
     */
    public function scopeByReference(
        Builder $query,
        string $referenceType,
        int $referenceId
    ): Builder {
        return $query
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId);
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic
    |--------------------------------------------------------------------------
    */

    /**
     * Get the absolute movement quantity.
     */
    public function getMovementQuantity(): float
    {
        return abs((float) $this->quantity);
    }

    /**
     * Get the recorded stock balance after this movement.
     */
    public function getBalanceAfter(): float
    {
        return (float) $this->balance_after;
    }

    /**
     * Check whether the movement represents incoming stock.
     */
    public function isStockIn(): bool
    {
        return in_array(
            strtolower($this->movement_type),
            ['stock_in', 'in', 'purchase', 'return_in'],
            true
        );
    }

    /**
     * Check whether the movement represents outgoing stock.
     */
    public function isStockOut(): bool
    {
        return in_array(
            strtolower($this->movement_type),
            ['stock_out', 'out', 'sale', 'issue'],
            true
        );
    }

    /**
     * Check whether the movement represents an adjustment.
     */
    public function isAdjustment(): bool
    {
        return strtolower($this->movement_type) === 'adjustment';
    }
}
