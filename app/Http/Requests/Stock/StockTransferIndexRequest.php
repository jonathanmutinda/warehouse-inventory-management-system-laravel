<?php

declare(strict_types=1);

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

class StockTransferIndexRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user may view stock transfers.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'permission',
            'stock-transfer.view'
        ) ?? false;
    }

    /**
     * Get the validation rules for stock transfer listing filters.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'from_warehouse_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:warehouses,id',
            ],

            'to_warehouse_id' => [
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
            'from_warehouse_id' => 'source warehouse',
            'to_warehouse_id' => 'destination warehouse',
            'product_id' => 'product',
            'date_from' => 'start date',
            'date_to' => 'end date',
        ];
    }
}
