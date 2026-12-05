<?php

declare(strict_types=1);

namespace App\Http\Requests\PurchaseOrder;

use App\Models\PurchaseOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseOrderIndexRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user may view purchase orders.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'permission',
            'purchase-orders.view'
        ) ?? false;
    }

    /**
     * Get the validation rules for purchase order listing filters.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'nullable',
                'string',
                Rule::in(PurchaseOrder::allowedStatuses()),
            ],

            'supplier_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:suppliers,id',
            ],

            'warehouse_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:warehouses,id',
            ],

            'date_from' => [
                'nullable',
                'date',
            ],

            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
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
            'status' => 'purchase order status',
            'supplier_id' => 'supplier',
            'warehouse_id' => 'warehouse',
            'date_from' => 'start date',
            'date_to' => 'end date',
        ];
    }
}
