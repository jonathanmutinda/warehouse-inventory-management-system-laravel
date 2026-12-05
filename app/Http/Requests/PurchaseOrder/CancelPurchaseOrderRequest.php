<?php

declare(strict_types=1);

namespace App\Http\Requests\PurchaseOrder;

use Illuminate\Foundation\Http\FormRequest;

class CancelPurchaseOrderRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user may cancel purchase orders.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'permission',
            'purchase-orders.delete'
        ) ?? false;
    }

    /**
     * Get the validation rules for purchase order cancellation.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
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
            'notes' => 'cancellation notes',
        ];
    }
}
