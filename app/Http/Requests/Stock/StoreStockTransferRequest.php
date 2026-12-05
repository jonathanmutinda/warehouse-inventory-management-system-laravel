<?php

declare(strict_types=1);

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockTransferRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user may create stock transfers.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'permission',
            'stock-transfer.create'
        ) ?? false;
    }

    /**
     * Remove completely empty item rows before validation.
     *
     * Incomplete rows containing any entered value are retained
     * so that validation can report missing or invalid fields.
     */
    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (! is_array($items)) {
            return;
        }

        $filteredItems = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            foreach (['product_id', 'quantity', 'remarks'] as $field) {
                $value = $item[$field] ?? null;

                if (
                    is_scalar($value)
                    && trim((string) $value) !== ''
                ) {
                    $filteredItems[] = $item;

                    break;
                }
            }
        }

        $this->merge([
            'items' => array_values($filteredItems),
        ]);
    }

    /**
     * Get the validation rules for creating a stock transfer.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'from_warehouse_id' => [
                'required',
                'integer',
                'min:1',
                'exists:warehouses,id',
            ],

            'to_warehouse_id' => [
                'required',
                'integer',
                'min:1',
                'exists:warehouses,id',
                'different:from_warehouse_id',
            ],

            'transfer_date' => [
                'required',
                'date',
            ],

            'remarks' => [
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

            'items.*.remarks' => [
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
            'from_warehouse_id' => 'source warehouse',
            'to_warehouse_id' => 'destination warehouse',
            'transfer_date' => 'transfer date',
            'remarks' => 'remarks',
            'items' => 'stock transfer items',
            'items.*.product_id' => 'product',
            'items.*.quantity' => 'quantity',
            'items.*.remarks' => 'item remarks',
        ];
    }
}
