<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Permission extends Model
{
    use SoftDeletes;

    /**
     * Attributes allowed for mass assignment.
     */
    protected $fillable = [
        'name',
        'slug',
        'module',
        'description',
        'is_active',
    ];

    /**
     * Attribute casting.
     */
    protected function casts(): array
    {
        return [
            'is_active'  => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Get the roles assigned to this permission.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'role_permission',
            'permission_id',
            'role_id'
        )->withTimestamps();
    }

    /**
     * Scope active permissions.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope inactive permissions.
     */
    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('is_active', false);
    }

    /**
     * Scope permissions by module.
     */
    public function scopeByModule(
        Builder $query,
        string $module
    ): Builder {
        return $query->where('module', $module);
    }

    /**
     * Scope permissions by slug.
     */
    public function scopeBySlug(
        Builder $query,
        string $slug
    ): Builder {
        return $query->where('slug', $slug);
    }

    /**
     * Check whether the permission is active.
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }
}
