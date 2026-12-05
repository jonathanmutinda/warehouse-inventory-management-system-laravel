<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockInItem extends Model
{
    use HasFactory;

    /**
     * Attributes allowed for mass assignment.
     */
    protected $fillable = [
        'stock_in_id',
        'product_id',
        'quantity',
        'remarks',
    ];

    /**
     * Attribute casting.
     */
    protected function casts(): array
    {
        return [
            'stock_in_id' => 'integer',
            'product_id' => 'integer',
            'quantity' => 'decimal:4',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Get the parent stock-in document.
     */
    public function stockIn(): BelongsTo
    {
        return $this->belongsTo(StockIn::class);
    }

    /**
     * Get the associated product.
     */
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
     * Filter items by stock-in document.
     */
    public function scopeByStockIn(
        Builder $query,
        int $stockInId
    ): Builder {
        return $query->where('stock_in_id', $stockInId);
    }

    /**
     * Filter items by product.
     */
    public function scopeByProduct(
        Builder $query,
        int $productId
    ): Builder {
        return $query->where('product_id', $productId);
    }

    /**
     * Filter items with positive quantities.
     */
    public function scopeWithPositiveQuantity(Builder $query): Builder
    {
        return $query->where('quantity', '>', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic
    |--------------------------------------------------------------------------
    */

    /**
     * Get the recorded quantity.
     */
    public function getQuantity(): float
    {
        return (float) $this->quantity;
    }

    /**
     * Calculate the quantity value for a supplied unit cost.
     */
    public function calculateValue(float $unitCost): float
    {
        return round(
            $this->getQuantity() * $unitCost,
            2
        );
    }

    /**
     * Check whether the item has a valid positive quantity.
     */
    public function hasValidQuantity(): bool
    {
        return $this->getQuantity() > 0;
    }
}
