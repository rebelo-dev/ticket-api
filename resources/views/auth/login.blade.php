@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <div class="card mb-3">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">{{ __('Quick demo login') }}</h2>
                <div class="d-grid gap-2">
                    @foreach ([
                        ['label' => __('Admin'), 'email' => 'admin@test.com'],
                        ['label' => __('Agent'), 'email' => 'agent@test.com'],
                        ['label' => __('User'), 'email' => 'user@test.com'],
                    ] as $demo)
                        <form method="POST" action="{{ route('login.submit') }}">
                            @csrf
                            <input type="hidden" name="email" value="{{ $demo['email'] }}">
                            <input type="hidden" name="password" value="password">
                            <button type="submit" class="btn btn-outline-secondary w-100">
                                {{ __('Sign in as') }} {{ $demo['label'] }}
                            </button>
                        </form>
                    @endforeach
                </div>
                <p class="text-muted small mt-3 mb-0">
                    {{ __('Public demo board - no login required to browse.') }}
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-4">
                <h1 class="h4 mb-2">{{ __('Login') }}</h1>
                <p class="text-muted small mb-3">{{ __('Sign in to manage support tickets.') }}</p>

                <details class="mb-3">
                    <summary class="small text-secondary" style="cursor: pointer;">{{ __('Demo accounts') }}</summary>
                    <div class="small text-muted border rounded p-2 bg-light mt-2">
                        <div><strong>{{ __('Admin') }}:</strong> admin@test.com / password</div>
                        <div><strong>{{ __('Agent') }}:</strong> agent@test.com / password</div>
                        <div><strong>{{ __('User') }}:</strong> user@test.com / password</div>
                    </div>
                </details>

                <form method="POST" action="{{ route('login.submit') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">{{ __('Email') }}</label>
                        <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">{{ __('Password') }}</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">{{ __('Login') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
