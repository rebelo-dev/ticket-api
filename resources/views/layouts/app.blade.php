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
        .navbar .btn-sm { --bs-btn-font-size: 1rem; }
        .navbar .btn-outline-secondary { --bs-btn-color: #374151; }
        .lang-switch a { text-decoration: none; font-weight: 600; }
        .lang-switch a.active { color: #111827; }
        .lang-switch a.inactive { color: #6b7280; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-xl bg-white border-bottom mb-4">
    <div class="container app-shell">
        <a class="navbar-brand fw-semibold" href="{{ route('home') }}">{{ __('Support Desk') }}</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbar" aria-controls="navbar" aria-expanded="false" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse gap-3" id="navbar">
            <div class="d-flex flex-column flex-xl-row gap-2 mx-auto my-2 my-xl-0">
                @auth
                    @foreach (auth()->user()->isStaff() ? ['me' => 'My tickets', 'unassigned' => 'Tickets to assume', '' => 'All tickets'] : ['' => 'My tickets'] as $filter => $label)
                        <a href="{{ route('home', array_filter(['assigned_to' => $filter])) }}"
                           class="btn btn-outline-secondary btn-sm {{ request()->routeIs('home', 'tickets.index') && (string) request('assigned_to') === $filter ? 'active' : '' }}">{{ __($label) }}</a>
                    @endforeach
                @endauth
            </div>

            @auth
                <a href="{{ route('tickets.create') }}" class="btn btn-primary btn-sm">{{ __('New ticket') }}</a>
            @endauth

            <div class="lang-switch small my-2 my-xl-0">
                <a href="{{ route('lang.switch', 'pt') }}" class="{{ app()->getLocale() === 'pt' ? 'active' : 'inactive' }}">PT</a>
                <span class="text-muted">/</span>
                <a href="{{ route('lang.switch', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'active' : 'inactive' }}">EN</a>
            </div>

            @auth
                <div class="dropdown">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ auth()->user()->name }} ({{ auth()->user()->roleLabel() }})
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        @include('auth.demo-logins', ['buttonClass' => 'dropdown-item'])
                        <hr class="dropdown-divider">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">{{ __('Logout') }}</button>
                        </form>
                    </div>
                </div>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
