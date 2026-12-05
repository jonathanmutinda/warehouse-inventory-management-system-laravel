<?php

declare(strict_types=1);

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    private const PRICE_LIMIT = '9999999999999.99';

    /**
     * Check whether the user has permission to create products.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('permission', 'products.create');
    }

    /**
     * Return the validation rules for a new product.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:220', 'unique:products,slug'],
            'sku' => ['required', 'string', 'max:100', 'unique:products,sku'],
            'barcode' => ['nullable', 'string', 'max:150', 'unique:products,barcode'],
            'description' => ['nullable', 'string'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:' . self::PRICE_LIMIT],
            'selling_price' => ['nullable', 'numeric', 'min:0', 'max:' . self::PRICE_LIMIT],
            'reorder_level' => ['nullable', 'numeric', 'min:0', 'max:' . self::PRICE_LIMIT],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Provide readable attribute names for validation errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'unit_id' => 'unit',
            'name' => 'product name',
            'slug' => 'product slug',
            'sku' => 'SKU',
            'barcode' => 'barcode',
            'description' => 'product description',
            'purchase_price' => 'purchase price',
            'selling_price' => 'selling price',
            'reorder_level' => 'reorder level',
            'is_active' => 'active status',
        ];
    }
}
