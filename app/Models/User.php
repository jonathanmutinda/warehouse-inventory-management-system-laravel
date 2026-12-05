<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Get the roles assigned to the user.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'role_user',
            'user_id',
            'role_id'
        )->withTimestamps();
    }

    /**
     * Get stock movements created by the user.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'created_by');
    }

    /**
     * Get purchase orders created by the user.
     */
    public function createdPurchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'created_by');
    }

    /**
     * Get purchase orders approved by the user.
     */
    public function approvedPurchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'approved_by');
    }

    /**
     * Get purchase orders received by the user.
     */
    public function receivedPurchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'received_by');
    }

    /**
     * Get purchase orders cancelled by the user.
     */
    public function cancelledPurchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'cancelled_by');
    }

    /**
     * Get stock-in records created by the user.
     */
    public function stockIns(): HasMany
    {
        return $this->hasMany(StockIn::class, 'created_by');
    }

    /**
     * Get stock-out records created by the user.
     */
    public function stockOuts(): HasMany
    {
        return $this->hasMany(StockOut::class, 'created_by');
    }

    /**
     * Get stock transfers created by the user.
     */
    public function stockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'created_by');
    }

    /**
     * Get audit logs belonging to the user.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Search users by name or email.
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        $search = trim($search);

        if ($search === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        });
    }

    /**
     * Get users assigned a particular role.
     */
    public function scopeWithRole(
        Builder $query,
        string $role
    ): Builder {
        return $query->whereHas('roles', function (Builder $query) use ($role) {
            $query->where('slug', $role)
                ->orWhere('name', $role);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Role and Permission Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Determine whether the user has a particular role.
     *
     * Accepts either the role slug or name.
     */
    public function hasRole(string $role): bool
    {
        return $this->roles()
            ->where(function (Builder $query) use ($role) {
                $query->where('slug', $role)
                    ->orWhere('name', $role);
            })
            ->exists();
    }

    /**
     * Determine whether the user has at least one of the supplied roles.
     *
     * Accepts an array of role slugs or names.
     *
     * @param array<string> $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        if (empty($roles)) {
            return false;
        }

        return $this->roles()
            ->where(function (Builder $query) use ($roles) {
                $query->whereIn('slug', $roles)
                    ->orWhereIn('name', $roles);
            })
            ->exists();
    }

    /**
     * Determine whether the user has a particular permission.
     *
     * Accepts either the permission slug or name.
     */
    public function hasPermission(string $permission): bool
    {
        return $this->roles()
            ->whereHas('permissions', function (Builder $query) use ($permission) {
                $query->where('slug', $permission)
                    ->orWhere('name', $permission);
            })
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Inventory Activity Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Determine whether the user has recorded stock movements.
     */
    public function hasStockMovements(): bool
    {
        return $this->stockMovements()->exists();
    }

    /**
     * Determine whether the user has created purchase orders.
     */
    public function hasPurchaseOrders(): bool
    {
        return $this->createdPurchaseOrders()->exists();
    }

    /**
     * Determine whether the user has recorded audit logs.
     */
    public function hasAuditLogs(): bool
    {
        return $this->auditLogs()->exists();
    }
}
