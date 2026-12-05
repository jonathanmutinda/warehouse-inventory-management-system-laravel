<?php

declare(strict_types=1);

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

class StockIndexRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user may view stock records.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'permission',
            'stock.view'
        ) ?? false;
    }

    /**
     * Get the validation rules for stock listing filters.
     *
     * @return array<string, list<string>>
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
        ];
    }
}
