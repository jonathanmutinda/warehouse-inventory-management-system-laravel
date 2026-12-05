<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Product;
use App\Services\Audit\AuditLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService
{
    private const SLUG_LIMIT = 220;

    private const DEFAULT_ZERO_FIELDS = [
        'purchase_price',
        'selling_price',
        'reorder_level',
    ];

    private const TRACKED_FIELDS = [
        'category_id',
        'unit_id',
        'name',
        'slug',
        'sku',
        'barcode',
        'description',
        'purchase_price',
        'selling_price',
        'reorder_level',
        'is_active',
    ];

    public function __construct(
        private readonly AuditLogService $audit,
    ) {
    }

    /**
     * Return products with their category and unit.
     */
    public function list(): Builder
    {
        return Product::query()
            ->with(['category', 'unit'])
            ->latest();
    }

    /**
     * Save a new product and its audit record.
     */
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data): Product {
            $data['slug'] = $this->resolveSlug(
                $data['slug'] ?? null,
                $data['name'] ?? 'item'
            );

            $data = $this->applyNumericDefaults($data);

            $product = Product::create($data)->refresh();

            $this->audit->record(
                event: 'created',
                module: 'products',
                auditable: $product,
                description: sprintf(
                    'Product "%s" was created.',
                    $product->name
                ),
                newValues: $this->collectAuditValues($product),
                metadata: [
                    'model' => 'product',
                ],
            );

            return $product;
        });
    }

    /**
     * Update a product and record only modified fields.
     */
    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $previousValues = $this->collectAuditValues($product);

            $data['slug'] = $this->resolveSlug(
                $data['slug'] ?? null,
                $data['name'] ?? $product->name,
                (int) $product->getKey()
            );

            $data = $this->applyNumericDefaults($data, true);

            $product->update($data);
            $product->refresh();

            [$oldChanges, $newChanges] = $this->findAuditChanges(
                $previousValues,
                $this->collectAuditValues($product)
            );

            if ($newChanges !== []) {
                $this->audit->record(
                    event: 'updated',
                    module: 'products',
                    auditable: $product,
                    description: sprintf(
                        'Product "%s" was updated.',
                        $product->name
                    ),
                    oldValues: $oldChanges,
                    newValues: $newChanges,
                    metadata: [
                        'model' => 'product',
                    ],
                );
            }

            return $product;
        });
    }

    /**
     * Soft-delete a product and record the deletion.
     */
    public function delete(Product $product): bool|null
    {
        return DB::transaction(function () use ($product): bool|null {
            $previousValues = $this->collectAuditValues($product);
            $productName = $product->name;

            $result = $product->delete();

            if ($result) {
                $this->audit->record(
                    event: 'deleted',
                    module: 'products',
                    auditable: $product,
                    description: sprintf(
                        'Product "%s" was deleted.',
                        $productName
                    ),
                    oldValues: $previousValues,
                    metadata: [
                        'model' => 'product',
                    ],
                );
            }

            return $result;
        });
    }

    /**
     * Produce a unique slug, including against soft-deleted products.
     */
    private function resolveSlug(
        ?string $requestedSlug,
        string $fallbackName,
        ?int $excludedProductId = null
    ): string {
        $source = trim((string) $requestedSlug);

        if ($source === '') {
            $source = $fallbackName;
        }

        $base = Str::slug($source);

        if ($base === '') {
            $base = 'item';
        }

        $base = substr($base, 0, self::SLUG_LIMIT);
        $candidate = $base;
        $number = 2;

        while ($this->slugIsTaken($candidate, $excludedProductId)) {
            $suffix = '-'.$number++;

            $candidate = substr(
                $base,
                0,
                self::SLUG_LIMIT - strlen($suffix)
            ).$suffix;
        }

        return $candidate;
    }

    private function slugIsTaken(
        string $slug,
        ?int $excludedProductId = null
    ): bool {
        $query = Product::withTrashed()
            ->where('slug', $slug);

        if ($excludedProductId !== null) {
            $query->whereKeyNot($excludedProductId);
        }

        return $query->exists();
    }

    /**
     * Set missing numeric values to zero.
     */
    private function applyNumericDefaults(
        array $data,
        bool $update = false
    ): array {
        foreach (self::DEFAULT_ZERO_FIELDS as $field) {
            if ($update && ! array_key_exists($field, $data)) {
                continue;
            }

            if (
                ! array_key_exists($field, $data)
                || $data[$field] === null
                || $data[$field] === ''
            ) {
                $data[$field] = 0;
            }
        }

        return $data;
    }

    /**
     * Capture the fields used for audit history.
     *
     * @return array<string, mixed>
     */
    private function collectAuditValues(Product $product): array
    {
        $values = [];

        foreach (self::TRACKED_FIELDS as $field) {
            $values[$field] = $product->getAttribute($field);
        }

        return $values;
    }

    /**
     * Compare old and new values and return only modified fields.
     *
     * @param array<string, mixed> $oldValues
     * @param array<string, mixed> $newValues
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function findAuditChanges(
        array $oldValues,
        array $newValues
    ): array {
        $before = [];
        $after = [];

        foreach ($newValues as $field => $newValue) {
            $oldValue = $oldValues[$field] ?? null;

            if ($oldValue === $newValue) {
                continue;
            }

            $before[$field] = $oldValue;
            $after[$field] = $newValue;
        }

        return [$before, $after];
    }
}
