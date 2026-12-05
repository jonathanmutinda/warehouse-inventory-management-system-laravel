<?php

declare(strict_types=1);

namespace App\Http\Requests\Supplier;

use Illuminate\Foundation\Http\FormRequest;

class StoreSupplierRequest extends FormRequest
{
    private const BALANCE_LIMIT = '9999999999999.99';

    /**
     * Determine whether the user can create suppliers.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('permission', 'suppliers.create');
    }

    /**
     * Define the validation rules for supplier creation.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'company_name' => ['nullable', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'opening_balance' => [
                'nullable',
                'numeric',
                'min:0',
                'max:' . self::BALANCE_LIMIT,
            ],
            'current_balance' => [
                'nullable',
                'numeric',
                'min:0',
                'max:' . self::BALANCE_LIMIT,
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Provide readable attribute names for validation errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'supplier name',
            'company_name' => 'company name',
            'email' => 'email address',
            'phone' => 'phone number',
            'address' => 'address',
            'tax_number' => 'tax number',
            'opening_balance' => 'opening balance',
            'current_balance' => 'current balance',
            'is_active' => 'active status',
        ];
    }
}
