<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogService
{
    /**
     * Sensitive field names that must never be stored in audit values.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
        'api_token',
        'access_token',
        'refresh_token',
        'authorization',
        'secret',
        'client_secret',
        'secret_key',
        'private_key',
        'key',
        'cookie',
        'set_cookie',
        'session',
        'csrf_token',
        '_token',
        'card_number',
        'credit_card',
        'cvv',
        'cvc',
    ];

    /**
     * Record an application audit event.
     *
     * An explicitly supplied user takes precedence over the
     * currently authenticated user.
     */
    public function record(
        string $event,
        string $module,
        ?Model $auditable = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null,
        ?User $user = null
    ): AuditLog {
        $authenticatedUser = auth()->user();

        if (
            $user === null
            && $authenticatedUser instanceof User
        ) {
            $user = $authenticatedUser;
        }

        $request = $this->currentRequest();

        return AuditLog::query()->create([
            'user_id' => $user?->getKey(),
            'event' => $event,
            'module' => $module,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'description' => $description,
            'old_values' => $this->sanitizeValues($oldValues),
            'new_values' => $this->sanitizeValues($newValues),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'url' => $request?->fullUrl(),
            'method' => $request?->method(),
            'metadata' => $this->sanitizeValues($metadata),
        ]);
    }

    /**
     * Get the current HTTP request when available.
     *
     * Audit events may also be recorded by console commands
     * or background processes without an HTTP request.
     */
    private function currentRequest(): ?Request
    {
        if (! app()->bound('request')) {
            return null;
        }

        $request = request();

        return $request instanceof Request ? $request : null;
    }

    /**
     * Recursively remove sensitive values from audit data.
     *
     * @param array<string|int, mixed>|null $values
     * @return array<string|int, mixed>|null
     */
    private function sanitizeValues(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $sanitized = [];

        foreach ($values as $key => $value) {
            if (
                is_string($key)
                && $this->isSensitiveKey($key)
            ) {
                continue;
            }

            $sanitized[$key] = is_array($value)
                ? $this->sanitizeValues($value)
                : $value;
        }

        return $sanitized;
    }

    /**
     * Determine whether a field name identifies sensitive information.
     */
    private function isSensitiveKey(string $key): bool
    {
        $normalizedKey = strtolower(
            str_replace(
                ['-', ' '],
                '_',
                trim($key)
            )
        );

        return in_array(
            $normalizedKey,
            self::SENSITIVE_KEYS,
            true
        );
    }
}
