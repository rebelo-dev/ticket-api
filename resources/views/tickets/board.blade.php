@extends('layouts.app')

@section('content')
<div class="py-3 py-md-4 mb-3">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
        <div>
            <span class="badge text-bg-light border mb-2">{{ __('Recruiter-friendly demo') }}</span>
            <h1 class="display-6 fw-semibold mb-2">{{ __('Support Desk') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Browse tickets as a kanban board. Login only when you want to create or manage tickets.') }}
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tickets.create') }}" class="btn btn-primary">{{ __('New ticket') }}</a>
            @guest
                <a href="{{ route('login') }}" class="btn btn-outline-secondary">{{ __('Login') }}</a>
            @endguest
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card"><div class="card-body py-3">
            <div class="text-muted small">{{ __('Total') }}</div>
            <div class="fs-4 fw-semibold">{{ $stats['total'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card"><div class="card-body py-3">
            <div class="text-muted small">{{ __('Open') }}</div>
            <div class="fs-4 fw-semibold text-primary">{{ $stats['open'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card"><div class="card-body py-3">
            <div class="text-muted small">{{ __('In progress') }}</div>
            <div class="fs-4 fw-semibold text-warning">{{ $stats['in_progress'] }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card"><div class="card-body py-3">
            <div class="text-muted small">{{ __('Closed') }}</div>
            <div class="fs-4 fw-semibold text-success">{{ $stats['closed'] }}</div>
        </div></div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('home') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">{{ __('Search') }}</label>
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="{{ __('Search tickets...') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Priority') }}</label>
                <select name="priority" class="form-select">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($priorities as $priority)
                        <option value="{{ $priority }}" @selected(request('priority') === $priority)>{{ __(ucfirst($priority)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Category') }}</label>
                <select name="category" class="form-select">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ __(ucfirst($category)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary w-100">{{ __('Filter') }}</button>
                <a href="{{ route('home') }}" class="btn btn-outline-secondary w-100">{{ __('Clear') }}</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
    @foreach ([
        'open' => ['label' => __('Open'), 'color' => 'primary', 'items' => $columns['open']],
        'in_progress' => ['label' => __('In progress'), 'color' => 'warning', 'items' => $columns['in_progress']],
        'closed' => ['label' => __('Closed'), 'color' => 'success', 'items' => $columns['closed']],
    ] as $key => $column)
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <div class="fw-semibold">
                        <span class="badge text-bg-{{ $column['color'] }} me-2">&nbsp;</span>
                        {{ $column['label'] }}
                    </div>
                    <span class="badge text-bg-light border">{{ $column['items']->count() }}</span>
                </div>
                <div class="card-body" style="min-height: 320px; background: #fbfcfe;">
                    @forelse ($column['items'] as $ticket)
                        <a href="{{ route('tickets.show', $ticket) }}" class="text-decoration-none text-reset d-block mb-3">
                            <div class="card border shadow-none">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div class="small text-muted">#{{ $ticket->id }}</div>
                                        <span class="badge badge-priority-{{ $ticket->priority }}">{{ __(ucfirst($ticket->priority)) }}</span>
                                    </div>
                                    <div class="fw-semibold mb-2">{{ $ticket->title }}</div>
                                    <div class="small text-muted mb-2">{{ \Illuminate\Support\Str::limit($ticket->description, 90) }}</div>
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <span class="badge text-bg-light border">{{ __(ucfirst($ticket->category)) }}</span>
                                    </div>
                                    <div class="small text-muted d-flex justify-content-between gap-2">
                                        <span>{{ $ticket->assignee?->name ?? __('Unassigned') }}</span>
                                        <span>{{ $ticket->updated_at->format('d/m/Y') }}</span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="text-center text-muted py-5 small">{{ __('No tickets found.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
