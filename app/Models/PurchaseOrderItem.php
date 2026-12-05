<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    use HasFactory;

    /**
     * Attributes allowed for mass assignment.
     */
    protected $fillable = [
        'purchase_order_id',
        'product_id',
        'quantity',
        'received_quantity',
        'unit_cost',
        'line_total',
        'notes',
    ];

    /**
     * Attribute casting.
     */
    protected function casts(): array
    {
        return [
            'purchase_order_id' => 'integer',
            'product_id' => 'integer',

            'quantity' => 'decimal:3',
            'received_quantity' => 'decimal:3',

            'unit_cost' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Get the parent purchase order.
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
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
     * Filter items belonging to a purchase order.
     */
    public function scopeByPurchaseOrder(
        Builder $query,
        int $purchaseOrderId
    ): Builder {
        return $query->where('purchase_order_id', $purchaseOrderId);
    }

    /**
     * Filter items belonging to a product.
     */
    public function scopeByProduct(
        Builder $query,
        int $productId
    ): Builder {
        return $query->where('product_id', $productId);
    }

    /**
     * Get items that are not fully received.
     */
    public function scopePendingReceipt(Builder $query): Builder
    {
        return $query->whereColumn(
            'received_quantity',
            '<',
            'quantity'
        );
    }

    /**
     * Get fully received items.
     */
    public function scopeFullyReceived(Builder $query): Builder
    {
        return $query->whereColumn(
            'received_quantity',
            '>=',
            'quantity'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic
    |--------------------------------------------------------------------------
    */

    /**
     * Calculate the outstanding quantity.
     */
    public function outstandingQuantity(): float
    {
        return max(
            0,
            (float) $this->quantity - (float) $this->received_quantity
        );
    }

    /**
     * Determine whether the item has been fully received.
     */
    public function isFullyReceived(): bool
    {
        return $this->outstandingQuantity() <= 0;
    }

    /**
     * Determine whether the item has been partially received.
     */
    public function isPartiallyReceived(): bool
    {
        return (float) $this->received_quantity > 0
            && ! $this->isFullyReceived();
    }

    /**
     * Determine whether the item is awaiting receipt.
     */
    public function isPendingReceipt(): bool
    {
        return (float) $this->received_quantity <= 0;
    }

    /**
     * Calculate the total value of the item.
     */
    public function calculateLineTotal(): float
    {
        return round(
            (float) $this->quantity * (float) $this->unit_cost,
            2
        );
    }

    /**
     * Calculate the value of the outstanding quantity.
     */
    public function outstandingValue(): float
    {
        return round(
            $this->outstandingQuantity() * (float) $this->unit_cost,
            2
        );
    }
}
