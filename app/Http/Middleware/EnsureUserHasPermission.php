<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Handle an incoming request.
     *
     * A user must have at least one of the supplied permissions
     * to access the requested resource.
     *
     * @param Closure(Request): Response $next
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$permissions
    ): Response {
        $user = $request->user();

        if ($user === null || $permissions === []) {
            abort(Response::HTTP_FORBIDDEN);
        }

        foreach ($permissions as $permission) {
            $permission = trim($permission);

            if ($permission !== '' && $user->hasPermission($permission)) {
                return $next($request);
            }
        }

        abort(Response::HTTP_FORBIDDEN);
    }
}
