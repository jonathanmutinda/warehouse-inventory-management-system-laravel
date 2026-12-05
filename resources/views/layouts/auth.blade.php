
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Inventory - Sign In')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
    <main class="auth-shell">

        <section class="auth-visual">
            <a href="{{ route('login') }}" class="auth-brand">
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z"
                              stroke="currentColor" stroke-width="1.7"
                              stroke-linejoin="round"/>
                        <path d="M3.5 7.8 12 12l8.5-4.2M12 12v9"
                              stroke="currentColor" stroke-width="1.7"
                              stroke-linejoin="round"/>
                    </svg>
                </span>

                <span>
                    <span class="brand-title">Inventory</span>
                    <span class="brand-subtitle">Management System</span>
                </span>
            </a>

            <div class="auth-copy">
                <span class="auth-kicker">INVENTORY MANAGEMENT</span>

                <h1>Manage your inventory. Simplify your business.</h1>

                <p>
                    Take control of your products, warehouses, suppliers
                    and stock movements from one central platform.
                </p>

                <div class="auth-feature-list">
                    <div>
                        <span class="auth-feature-icon">✓</span>
                        Real-time stock tracking
                    </div>
                    <div>
                        <span class="auth-feature-icon">✓</span>
                        Smarter warehouse management
                    </div>
                    <div>
                        <span class="auth-feature-icon">✓</span>
                        Clear inventory reports
                    </div>
                </div>
            </div>

            <div class="auth-footer">
                © {{ date('Y') }} Inventory Management System.
                All rights reserved.
            </div>
        </section>

        <section class="auth-panel">
            <div class="auth-card-wrap">
                @yield('content')
            </div>
        </section>

    </main>
</body>
</html>
