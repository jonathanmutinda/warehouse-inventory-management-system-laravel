<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOut extends Model
{
    use HasFactory;

    /**
     * Attributes allowed for mass assignment.
     */
    protected $fillable = [
        'document_no',
        'warehouse_id',
        'stock_date',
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
            'created_by' => 'integer',
            'stock_date' => 'date',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Get the warehouse associated with this stock-out document.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the user who created this stock-out document.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the stock-out line items.
     */
    public function items(): HasMany
    {
        return $this->hasMany(StockOutItem::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Filter stock-out documents by warehouse.
     */
    public function scopeByWarehouse(
        Builder $query,
        int $warehouseId
    ): Builder {
        return $query->where('warehouse_id', $warehouseId);
    }

    /**
     * Filter stock-out documents by creator.
     */
    public function scopeByCreator(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where('created_by', $userId);
    }

    /**
     * Filter stock-out documents within a date range.
     */
    public function scopeBetweenDates(
        Builder $query,
        $startDate,
        $endDate
    ): Builder {
        return $query->whereBetween('stock_date', [
            $startDate,
            $endDate,
        ]);
    }

    /**
     * Search stock-out documents by document number.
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
     * Check whether the stock-out document contains items.
     */
    public function hasItems(): bool
    {
        return $this->items()->exists();
    }

    /**
     * Get the number of item records.
     */
    public function itemsCount(): int
    {
        return $this->items()->count();
    }

    /**
     * Calculate the total quantity issued.
     */
    public function totalQuantity(): float
    {
        return (float) $this->items()->sum('quantity');
    }
}
