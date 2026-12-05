<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseStock extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'warehouse_id',
        'product_id',
        'quantity',
        'reserved_quantity',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'warehouse_id' => 'integer',
            'product_id' => 'integer',
            'quantity' => 'decimal:4',
            'reserved_quantity' => 'decimal:4',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Filter stock records by warehouse.
     */
    public function scopeByWarehouse(
        Builder $query,
        int $warehouseId
    ): Builder {
        return $query->where('warehouse_id', $warehouseId);
    }

    /**
     * Filter stock records by product.
     */
    public function scopeByProduct(
        Builder $query,
        int $productId
    ): Builder {
        return $query->where('product_id', $productId);
    }

    /**
     * Filter records with available stock.
     */
    public function scopeWithAvailableStock(Builder $query): Builder
    {
        return $query->whereRaw(
            'quantity > reserved_quantity'
        );
    }

    /**
     * Filter records with no available stock.
     */
    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->whereRaw(
            'quantity <= reserved_quantity'
        );
    }

    /**
     * Filter records with positive physical quantity.
     */
    public function scopeWithPositiveQuantity(Builder $query): Builder
    {
        return $query->where('quantity', '>', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Stock Quantity Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Get the physical stock quantity.
     */
    public function getQuantity(): float
    {
        return (float) $this->quantity;
    }

    /**
     * Get the reserved stock quantity.
     */
    public function getReservedQuantity(): float
    {
        return (float) $this->reserved_quantity;
    }

    /**
     * Calculate the available stock quantity.
     */
    public function getAvailableQuantity(): float
    {
        return max(
            0,
            $this->getQuantity() - $this->getReservedQuantity()
        );
    }

    /**
     * Determine whether available stock exists.
     */
    public function hasAvailableStock(): bool
    {
        return $this->getAvailableQuantity() > 0;
    }

    /**
     * Determine whether the physical stock is zero or less.
     */
    public function isOutOfStock(): bool
    {
        return $this->getQuantity() <= 0;
    }

    /**
     * Determine whether all physical stock is reserved.
     */
    public function isFullyReserved(): bool
    {
        return $this->getQuantity() > 0
            && $this->getReservedQuantity() >= $this->getQuantity();
    }
}
