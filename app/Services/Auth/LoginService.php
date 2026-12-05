<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginService
{
    private const MAX_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 60;

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * Authenticate a user and regenerate their session.
     *
     * @throws ValidationException
     */
    public function login(LoginRequest $request): void
    {
        $throttleKey = $request->throttleKey();

        $this->ensureIsNotRateLimited($throttleKey);

        if (! Auth::attempt(
            $request->credentials(),
            $request->remember()
        )) {
            RateLimiter::hit(
                $throttleKey,
                self::LOCKOUT_SECONDS
            );

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $this->auditLogService->record(
            event: 'login',
            module: 'auth',
            auditable: $user,
            description: 'User logged in.',
            metadata: [
                'email' => (string) $request->string('email')->trim(),
            ],
            user: $user,
        );
    }

    /**
     * Log out the authenticated user and invalidate their session.
     */
    public function logout(Request $request): void
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->auditLogService->record(
                event: 'logout',
                module: 'auth',
                auditable: $user,
                description: 'User logged out.',
                user: $user,
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();
    }

    /**
     * Reject authentication attempts when the rate limit is exceeded.
     *
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(string $throttleKey): void
    {
        if (! RateLimiter::tooManyAttempts(
            $throttleKey,
            self::MAX_ATTEMPTS
        )) {
            return;
        }

        $seconds = RateLimiter::availableIn($throttleKey);

        throw ValidationException::withMessages([
            'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
        ]);
    }
}
