<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\LoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login
    |--------------------------------------------------------------------------
    */

    /**
     * Display the login form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate the user and create a session.
     */
    public function store(
        LoginRequest $request,
        LoginService $loginService,
    ): RedirectResponse {
        $loginService->login($request);

        return redirect()->intended(route('dashboard'));
    }

    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */

    /**
     * Log out the authenticated user and invalidate the session.
     */
    public function destroy(
        Request $request,
        LoginService $loginService,
    ): RedirectResponse {
        $loginService->logout($request);

        return redirect()->route('login');
    }
}
