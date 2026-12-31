@extends('layouts.app')

@section('content')
<div class="mb-3">
    <a href="{{ route('home') }}" class="text-decoration-none">&larr; {{ __('Back to board') }}</a>
</div>

<div class="card">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">{{ __('Create ticket') }}</h1>
        <p class="text-muted">{{ __('Describe the issue so the support team can help you.') }}</p>

        <form method="POST" action="{{ route('tickets.store') }}">
            @csrf
            <div class="mb-3">
                <label for="title" class="form-label">{{ __('Title') }}</label>
                <input type="text" class="form-control" id="title" name="title" value="{{ old('title') }}" required>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">{{ __('Description') }}</label>
                <textarea class="form-control" id="description" name="description" rows="5" required>{{ old('description') }}</textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="priority" class="form-label">{{ __('Priority') }}</label>
                    <select name="priority" id="priority" class="form-select" required>
                        @foreach ($priorities as $priority)
                            <option value="{{ $priority }}" @selected(old('priority', 'medium') === $priority)>{{ __(ucfirst($priority)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="category" class="form-label">{{ __('Category') }}</label>
                    <select name="category" id="category" class="form-select" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', 'other') === $category)>{{ __(ucfirst($category)) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">{{ __('Submit ticket') }}</button>
                <a href="{{ route('home') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
