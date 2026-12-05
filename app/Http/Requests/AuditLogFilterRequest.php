<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditLogFilterRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user may submit audit filters.
     *
     * Access to audit logs must also be enforced by the route
     * middleware or the relevant controller authorization.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules for audit log filters.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:users,id',
            ],

            'module' => [
                'nullable',
                'string',
                'max:100',
            ],

            'event' => [
                'nullable',
                'string',
                'max:100',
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
            'user_id' => 'user',
            'module' => 'module',
            'event' => 'event',
            'date_from' => 'start date',
            'date_to' => 'end date',
        ];
    }
}
