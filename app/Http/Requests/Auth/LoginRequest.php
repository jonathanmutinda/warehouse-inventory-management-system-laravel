<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to submit login credentials.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules for login credentials.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'email',
            ],

            'password' => [
                'required',
                'string',
            ],

            'remember' => [
                'nullable',
                'boolean',
            ],
        ];
    }

    /**
     * Get the validated credentials used for authentication.
     *
     * @return array{email: string, password: string}
     */
    public function credentials(): array
    {
        return $this->safe()->only([
            'email',
            'password',
        ]);
    }

    /**
     * Determine whether the user requested a persistent login session.
     */
    public function remember(): bool
    {
        return $this->boolean('remember');
    }

    /**
     * Generate a normalized rate-limiting key for login attempts.
     */
    public function throttleKey(): string
    {
        $email = Str::lower(trim((string) $this->input('email', '')));

        return $email . '|' . $this->ip();
    }
}
