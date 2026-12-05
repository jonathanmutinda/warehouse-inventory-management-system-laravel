<?php

declare(strict_types=1);

namespace App\Http\Requests\PurchaseOrder;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePurchaseOrderRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user may update purchase orders.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'permission',
            'purchase-orders.update'
        ) ?? false;
    }

    /**
     * Get the validation rules for updating a purchase order.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => [
                'required',
                'integer',
                'min:1',
                'exists:suppliers,id',
            ],

            'warehouse_id' => [
                'required',
                'integer',
                'min:1',
                'exists:warehouses,id',
            ],

            'order_date' => [
                'required',
                'date',
            ],

            'expected_date' => [
                'nullable',
                'date',
                'after_or_equal:order_date',
            ],

            'discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'tax_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'shipping_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.product_id' => [
                'required',
                'integer',
                'min:1',
                'distinct',
                'exists:products,id',
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'items.*.unit_cost' => [
                'required',
                'numeric',
                'min:0',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'supplier_id' => 'supplier',
            'warehouse_id' => 'warehouse',
            'order_date' => 'order date',
            'expected_date' => 'expected delivery date',
            'discount_amount' => 'discount amount',
            'tax_amount' => 'tax amount',
            'shipping_amount' => 'shipping amount',
            'notes' => 'purchase order notes',
            'items' => 'order items',
            'items.*.product_id' => 'product',
            'items.*.quantity' => 'quantity',
            'items.*.unit_cost' => 'unit cost',
            'items.*.notes' => 'item notes',
        ];
    }
}
