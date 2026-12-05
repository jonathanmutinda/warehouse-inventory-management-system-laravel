<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOutItem extends Model
{
    use HasFactory;

    /**
     * Attributes allowed for mass assignment.
     */
    protected $fillable = [
        'stock_out_id',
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
            'stock_out_id' => 'integer',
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
     * Get the parent stock-out document.
     */
    public function stockOut(): BelongsTo
    {
        return $this->belongsTo(StockOut::class);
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
     * Filter items by stock-out document.
     */
    public function scopeByStockOut(
        Builder $query,
        int $stockOutId
    ): Builder {
        return $query->where('stock_out_id', $stockOutId);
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
     * Retrieve items with positive quantities.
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
     * Get the recorded issued quantity.
     */
    public function getQuantity(): float
    {
        return (float) $this->quantity;
    }

    /**
     * Calculate the value of the issued quantity.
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
