<?php

declare(strict_types=1);

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockMovementIndexRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user may view stock movements.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'permission',
            'stock.view'
        ) ?? false;
    }

    /**
     * Get the validation rules for stock movement filters.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'warehouse_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:warehouses,id',
            ],

            'product_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:products,id',
            ],

            'movement_type' => [
                'nullable',
                'string',
                Rule::in([
                    'opening_balance',
                    'adjustment_in',
                    'adjustment_out',
                    'purchase_in',
                    'stock_in',
                    'stock_out',
                    'transfer_in',
                    'transfer_out',
                ]),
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
            'warehouse_id' => 'warehouse',
            'product_id' => 'product',
            'movement_type' => 'movement type',
            'date_from' => 'start date',
            'date_to' => 'end date',
        ];
    }
}
