@extends('layouts.app')

@section('content')
<div class="mb-3">
    <a href="{{ route('home') }}" class="text-decoration-none">&larr; {{ __('Back to board') }}</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <div class="text-muted small mb-1">#{{ $ticket->id }}</div>
                        <h1 class="h4 mb-2">{{ $ticket->title }}</h1>
                        <div class="d-flex gap-2 flex-wrap">
                            <span class="badge badge-status-{{ $ticket->status }}">{{ __($ticket->status === 'in_progress' ? 'In progress' : ucfirst($ticket->status)) }}</span>
                            <span class="badge badge-priority-{{ $ticket->priority }}">{{ __(ucfirst($ticket->priority)) }}</span>
                            <span class="badge text-bg-light border">{{ __(ucfirst($ticket->category)) }}</span>
                            <span class="badge text-bg-light border">{{ strtoupper($ticket->support_level) }}</span>
                        </div>
                    </div>
                </div>

                <p class="mb-0" style="white-space: pre-wrap;">{{ $ticket->description }}</p>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body p-4">
                <h2 class="h5 mb-3">{{ __('Comments') }}</h2>

                @forelse ($comments as $comment)
                    <div class="p-3 rounded mb-3 {{ $comment->is_internal ? 'comment-internal' : 'comment-public' }}">
                        <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                            <div class="small">
                                <strong>{{ $comment->user?->name ?? 'Unknown user' }}</strong>
                                <span class="text-muted">· {{ $comment->user?->roleLabel() }}</span>
                                @if ($comment->is_internal)
                                    <span class="badge text-bg-warning ms-2">{{ __('Internal note') }}</span>
                                @endif
                            </div>
                            <div class="text-muted small">{{ $comment->created_at->format('d/m/Y H:i') }}</div>
                        </div>
                        <div style="white-space: pre-wrap;">{{ $comment->content }}</div>
                    </div>
                @empty
                    <p class="text-muted mb-0">{{ __('No comments yet.') }}</p>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-body p-4">
                @auth
                    @if (auth()->user()->isStaff() || auth()->id() === $ticket->user_id)
                        <h2 class="h5 mb-3">{{ auth()->user()->isStaff() ? __('Add reply or internal note') : __('Add a reply') }}</h2>
                        <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}">
                            @csrf
                            <div class="mb-3">
                                <label for="content" class="form-label">{{ __('Message') }}</label>
                                <textarea name="content" id="content" rows="4" class="form-control" required>{{ old('content') }}</textarea>
                            </div>
                            @if (auth()->user()->isStaff())
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" value="1" id="is_internal" name="is_internal" {{ old('is_internal') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_internal">
                                        {{ __('Internal note (only agents/admins can see this)') }}
                                    </label>
                                </div>
                            @endif
                            <button type="submit" class="btn btn-primary">{{ __('Send') }}</button>
                        </form>
                    @else
                        <p class="text-muted mb-0">{{ __('Login to reply or manage this ticket.') }}</p>
                    @endif
                @else
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <p class="text-muted mb-0">{{ __('Login to reply or manage this ticket.') }}</p>
                        <a href="{{ route('login') }}" class="btn btn-outline-primary">{{ __('Login') }}</a>
                    </div>
                @endauth
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">{{ __('Ticket details') }}</h2>
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">{{ __('Requester') }}</dt>
                    <dd class="col-7">{{ $ticket->user?->name ?? '—' }}</dd>

                    @auth
                        <dt class="col-5 text-muted">{{ __('Email') }}</dt>
                        <dd class="col-7">{{ $ticket->user?->email ?? '—' }}</dd>
                    @endauth

                    <dt class="col-5 text-muted">{{ __('Support level') }}</dt>
                    <dd class="col-7">{{ strtoupper($ticket->support_level) }}</dd>

                    <dt class="col-5 text-muted">{{ __('Assigned to') }}</dt>
                    <dd class="col-7">{{ $ticket->assignee?->name ?? __('Unassigned') }}</dd>

                    @if ($ticket->escalated_by)
                        <dt class="col-5 text-muted">{{ __('Escalated by') }}</dt>
                        <dd class="col-7">{{ $ticket->escalatedBy?->name ?? '—' }}</dd>
                    @endif

                    <dt class="col-5 text-muted">{{ __('Created') }}</dt>
                    <dd class="col-7">{{ $ticket->created_at->format('d/m/Y H:i') }}</dd>

                    <dt class="col-5 text-muted">{{ __('Updated') }}</dt>
                    <dd class="col-7 mb-0">{{ $ticket->updated_at->format('d/m/Y H:i') }}</dd>
                </dl>
            </div>
        </div>

        @auth
            @can('assume', $ticket)
                <form method="POST" action="{{ route('tickets.assume', $ticket) }}" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-primary w-100">{{ __('Assume ticket') }}</button>
                </form>
            @endcan

            @can('escalate', $ticket)
                <form method="POST" action="{{ route('tickets.escalate', $ticket) }}" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100">{{ __('Escalate to L2') }}</button>
                </form>
            @endcan

            @if (auth()->user()->isStaff())
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h2 class="h6 mb-3">{{ __('Assumption history') }}</h2>
                        @forelse ($ticket->assumptions as $assumption)
                            <div class="d-flex justify-content-between gap-2 small mb-1">
                                <span>{{ $assumption->user->name }} <span class="badge text-bg-light border">{{ strtoupper($assumption->support_level) }}</span></span>
                                <span class="text-muted">{{ $assumption->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                        @empty
                            <p class="text-muted small mb-0">{{ __('Not assumed yet.') }}</p>
                        @endforelse
                    </div>
                </div>
            @endif

            @can('update', $ticket)
                <div class="card">
                    <div class="card-body p-4">
                        <h2 class="h6 mb-3">{{ __('Update ticket') }}</h2>
                        <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                            @csrf
                            @method('PATCH')

                            <div class="mb-3">
                                <label class="form-label">{{ __('Status') }}</label>
                                <select name="status" class="form-select">
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" @selected(old('status', $ticket->status) === $status)>
                                            {{ __($status === 'in_progress' ? 'In progress' : ucfirst($status)) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Priority') }}</label>
                                <select name="priority" class="form-select">
                                    @foreach ($priorities as $priority)
                                        <option value="{{ $priority }}" @selected(old('priority', $ticket->priority) === $priority)>{{ __(ucfirst($priority)) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">{{ __('Category') }}</label>
                                <select name="category" class="form-select">
                                    @foreach ($categories as $category)
                                        <option value="{{ $category }}" @selected(old('category', $ticket->category) === $category)>{{ __(ucfirst($category)) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <button type="submit" class="btn btn-outline-primary w-100">{{ __('Save changes') }}</button>
                        </form>
                    </div>
                </div>
            @endcan
        @endauth
    </div>
</div>
@endsection
