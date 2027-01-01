@foreach ([
    ['label' => __('Admin') . ' (L2)', 'email' => 'admin@test.com'],
    ['label' => __('Agent') . ' (L1)', 'email' => 'agent@test.com'],
    ['label' => __('User'), 'email' => 'user@test.com'],
] as $demo)
    @continue(auth()->user()?->email === $demo['email'])
    <form method="POST" action="{{ route('login.submit') }}">
        @csrf
        <input type="hidden" name="email" value="{{ $demo['email'] }}">
        <input type="hidden" name="password" value="password">
        <button type="submit" class="{{ $buttonClass }}">{{ __('Sign in as') }} {{ $demo['label'] }}</button>
    </form>
@endforeach
