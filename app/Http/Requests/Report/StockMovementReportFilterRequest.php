<?php

declare(strict_types=1);

namespace App\Http\Requests\Report;

use App\Services\Report\StockMovementReportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockMovementReportFilterRequest extends FormRequest
{
    /**
     * Determine whether the current user is authorized.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'warehouse_id' => [
                'nullable',
                'integer',
                'exists:warehouses,id',
            ],

            'product_id' => [
                'nullable',
                'integer',
                'exists:products,id',
            ],

            'movement_type' => [
                'nullable',
                'string',
                Rule::in(array_keys(
                    StockMovementReportService::movementTypes()
                )),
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
     * Get custom validation attribute names.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'warehouse_id' => 'warehouse',
            'product_id' => 'product',
            'movement_type' => 'movement type',
            'date_from' => 'date from',
            'date_to' => 'date to',
        ];
    }
}
