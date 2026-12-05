<?php

declare(strict_types=1);

namespace App\Http\Requests\PurchaseOrder;

use Illuminate\Foundation\Http\FormRequest;

class ReceivePurchaseOrderRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user may receive purchase orders.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'permission',
            'purchase-orders.receive'
        ) ?? false;
    }

    /**
     * Get the validation rules for purchase order receiving.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.purchase_order_item_id' => [
                'required',
                'integer',
                'min:1',
                'distinct',
                'exists:purchase_order_items,id',
            ],

            'items.*.received_quantity' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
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
            'items' => 'receiving items',
            'items.*.purchase_order_item_id' => 'purchase order item',
            'items.*.received_quantity' => 'received quantity',
            'notes' => 'receiving notes',
        ];
    }
}
