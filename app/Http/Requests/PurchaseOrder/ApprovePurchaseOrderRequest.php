<?php

declare(strict_types=1);

namespace App\Http\Requests\PurchaseOrder;

use Illuminate\Foundation\Http\FormRequest;

class ApprovePurchaseOrderRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user may approve purchase orders.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(
            'permission',
            'purchase-orders.approve'
        ) ?? false;
    }

    /**
     * No additional request data is required for purchase order approval.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
