
@extends('layouts.auth')

@section('title', 'Sign In - Inventory')

@section('content')

<div class="login-container">

    <div class="login-heading">
        <div class="login-welcome-icon">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 3 4 7v10l8 4 8-4V7l-8-4Z"
                      stroke="currentColor" stroke-width="1.7"
                      stroke-linejoin="round"/>
                <path d="m4 7 8 4 8-4M12 11v10"
                      stroke="currentColor" stroke-width="1.7"/>
            </svg>
        </div>

        <h2>Welcome back</h2>
        <p>Sign in to access your inventory dashboard.</p>
    </div>

    @if ($errors->any())
        <div class="login-alert">
            <strong>Login unsuccessful.</strong>
            Please check your details and try again.
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="login-form-group">
            <label for="email">Email address</label>

            <div class="login-input-wrapper">
                <span class="login-input-icon">
                    <svg viewBox="0 0 24 24" fill="none">
                        <rect x="3" y="5" width="18" height="14" rx="2"
                              stroke="currentColor" stroke-width="1.7"/>
                        <path d="m4 7 8 6 8-6"
                              stroke="currentColor" stroke-width="1.7"/>
                    </svg>
                </span>

                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control @error('email') is-invalid @enderror"
                    placeholder="Enter your email address"
                    autocomplete="email"
                    autofocus
                    required
                >
            </div>

            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="login-form-group">
            <label for="password">Password</label>

            <div class="login-input-wrapper">
                <span class="login-input-icon">
                    <svg viewBox="0 0 24 24" fill="none">
                        <rect x="5" y="10" width="14" height="11" rx="2"
                              stroke="currentColor" stroke-width="1.7"/>
                        <path d="M8 10V7a4 4 0 0 1 8 0v3"
                              stroke="currentColor" stroke-width="1.7"/>
                    </svg>
                </span>

                <input
                    id="password"
                    type="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >

                <button
                    type="button"
                    class="password-toggle"
                    id="togglePassword"
                    aria-label="Show password"
                >
                    Show
                </button>
            </div>

            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="login-options">
            <label class="login-remember">
                <input
                    type="checkbox"
                    name="remember"
                    value="1"
                    @checked(old('remember'))
                >
                <span>Remember me</span>
            </label>
        </div>

        <button type="submit" class="login-submit">
            <span>Sign in to your account</span>
            <span aria-hidden="true">→</span>
        </button>

    </form>

    <div class="login-security">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 3 5 6v5c0 5 3 8 7 10 4-2 7-5 7-10V6l-7-3Z"
                  stroke="currentColor" stroke-width="1.7"/>
            <path d="m9 12 2 2 4-4"
                  stroke="currentColor" stroke-width="1.7"/>
        </svg>
        Secure access to your inventory system
    </div>

</div>

<script>
    document.getElementById('togglePassword').addEventListener('click', function () {
        const password = document.getElementById('password');

        const isHidden = password.type === 'password';

        password.type = isHidden ? 'text' : 'password';

        this.textContent = isHidden ? 'Hide' : 'Show';

        this.setAttribute(
            'aria-label',
            isHidden ? 'Hide password' : 'Show password'
        );
    });
</script>

@endsection
