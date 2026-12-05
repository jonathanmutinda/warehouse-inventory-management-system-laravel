<?php

declare(strict_types=1);

namespace App\Http\Requests\Warehouse;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class UpdateWarehouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(
            'permission',
            'warehouses.update'
        );
    }

    /**
     * Get the validation rules.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:50',
                $this->uniqueCodeRule(),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'contact_person' => [
                'nullable',
                'string',
                'max:255',
            ],
            'phone' => [
                'nullable',
                'string',
                'max:50',
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
            ],
            'address' => [
                'nullable',
                'string',
            ],
            'city' => [
                'nullable',
                'string',
                'max:100',
            ],
            'is_active' => [
                'nullable',
                'boolean',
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
            'code' => 'warehouse code',
            'name' => 'warehouse name',
            'contact_person' => 'contact person',
            'phone' => 'phone number',
            'email' => 'email address',
            'address' => 'address',
            'city' => 'city',
            'is_active' => 'active status',
        ];
    }

    private function uniqueCodeRule(): Unique
    {
        $rule = Rule::unique('warehouses', 'code');
        $warehouse = $this->route('warehouse');

        if ($warehouse instanceof Model) {
            return $rule->ignore($warehouse);
        }

        if (is_numeric($warehouse)) {
            return $rule->ignore((int) $warehouse);
        }

        return $rule;
    }
}