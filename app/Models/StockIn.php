<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockIn extends Model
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
     * Get the warehouse associated with this stock-in document.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the user who created this stock-in document.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the items recorded in this stock-in document.
     */
    public function items(): HasMany
    {
        return $this->hasMany(StockInItem::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Filter stock-in documents by warehouse.
     */
    public function scopeByWarehouse(
        Builder $query,
        int $warehouseId
    ): Builder {
        return $query->where('warehouse_id', $warehouseId);
    }

    /**
     * Filter stock-in documents by creator.
     */
    public function scopeByCreator(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where('created_by', $userId);
    }

    /**
     * Filter stock-in documents within a date range.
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
     * Search stock-in documents by document number.
     */
    public function scopeSearch(
        Builder $query,
        string $search
    ): Builder {
        return $query->where('document_no', 'like', "%{$search}%");
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic
    |--------------------------------------------------------------------------
    */

    /**
     * Check whether the stock-in document contains items.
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
     * Get the total quantity recorded in this stock-in document.
     */
    public function totalQuantity(): float
    {
        return (float) $this->items()->sum('quantity');
    }
}
