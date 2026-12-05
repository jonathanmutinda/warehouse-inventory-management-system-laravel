<?php

declare(strict_types=1);

namespace App\Http\Requests\Report;

use App\Models\PurchaseOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseOrderReportFilterRequest extends FormRequest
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
            'supplier_id' => [
                'nullable',
                'integer',
                'exists:suppliers,id',
            ],

            'warehouse_id' => [
                'nullable',
                'integer',
                'exists:warehouses,id',
            ],

            'status' => [
                'nullable',
                'string',
                Rule::in(PurchaseOrder::allowedStatuses()),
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
            'supplier_id' => 'supplier',
            'warehouse_id' => 'warehouse',
            'date_from' => 'date from',
            'date_to' => 'date to',
        ];
    }
}
