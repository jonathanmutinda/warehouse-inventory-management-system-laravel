<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class StockTransferItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'stock_transfer_id',
        'product_id',
        'quantity',
        'remarks',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_transfer_id' => 'integer',
            'product_id' => 'integer',
            'quantity' => 'decimal:4',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function stockTransfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class);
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

    public function scopeByStockTransfer(
        Builder $query,
        int $stockTransferId
    ): Builder {
        return $query->where('stock_transfer_id', $stockTransferId);
    }

    public function scopeByProduct(
        Builder $query,
        int $productId
    ): Builder {
        return $query->where('product_id', $productId);
    }

    public function scopeWithPositiveQuantity(Builder $query): Builder
    {
        return $query->where('quantity', '>', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Get the transfer quantity as a float.
     */
    public function getQuantity(): float
    {
        return (float) $this->quantity;
    }

    /**
     * Calculate the value of this transfer item.
     *
     * This does not modify stock or financial records.
     */
    public function calculateValue(float $unitCost): float
    {
        return round($this->getQuantity() * $unitCost, 2);
    }

    /**
     * Determine whether the transfer quantity is valid.
     */
    public function hasValidQuantity(): bool
    {
        return $this->getQuantity() > 0;
    }
}
