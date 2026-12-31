<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Support Desk') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fb; color: #1f2937; }
        .app-shell { max-width: 1280px; }
        .card { border: 0; box-shadow: 0 1px 2px rgba(15, 23, 42, .06); }
        .navbar-brand { letter-spacing: -0.02em; }
        .badge-status-open { background: #dbeafe; color: #1d4ed8; }
        .badge-status-in_progress { background: #fef3c7; color: #b45309; }
        .badge-status-closed { background: #dcfce7; color: #15803d; }
        .badge-priority-high { background: #fee2e2; color: #b91c1c; }
        .badge-priority-medium { background: #fef3c7; color: #b45309; }
        .badge-priority-low { background: #e5e7eb; color: #374151; }
        .comment-internal { background: #fffbeb; border-left: 4px solid #f59e0b; }
        .comment-public { background: #ffffff; border-left: 4px solid #3b82f6; }
        .lang-switch a { text-decoration: none; font-weight: 600; }
        .lang-switch a.active { color: #111827; }
        .lang-switch a.inactive { color: #6b7280; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom mb-4">
    <div class="container app-shell">
        <a class="navbar-brand fw-semibold" href="{{ route('home') }}">{{ __('Support Desk') }}</a>

        <div class="d-flex align-items-center gap-3 ms-auto">
            <div class="lang-switch small">
                <a href="{{ route('lang.switch', 'pt') }}" class="{{ app()->getLocale() === 'pt' ? 'active' : 'inactive' }}">PT</a>
                <span class="text-muted">/</span>
                <a href="{{ route('lang.switch', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'active' : 'inactive' }}">EN</a>
            </div>

            @auth
                <span class="text-muted small d-none d-md-inline">
                    {{ auth()->user()->name }}
                    <span class="badge text-bg-light border">{{ auth()->user()->role }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Logout') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm">{{ __('Login') }}</a>
            @endauth
        </div>
    </div>
</nav>

<main class="container app-shell pb-5">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1">{{ __('Please fix the following:') }}</div>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>
</body>
</html>
