<?php

declare(strict_types=1);

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockAdjustmentRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user may create stock adjustments.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'permission',
            'stock-adjustments.create'
        ) ?? false;
    }

    /**
     * Get the validation rules for creating a stock adjustment.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'warehouse_id' => [
                'required',
                'integer',
                'min:1',
                'exists:warehouses,id',
            ],

            'product_id' => [
                'required',
                'integer',
                'min:1',
                'exists:products,id',
            ],

            'movement_type' => [
                'required',
                'string',
                Rule::in([
                    'opening_balance',
                    'adjustment_in',
                    'adjustment_out',
                ]),
            ],

            'quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'remarks' => [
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
            'warehouse_id' => 'warehouse',
            'product_id' => 'product',
            'movement_type' => 'movement type',
            'quantity' => 'quantity',
            'remarks' => 'remarks',
        ];
    }
}
