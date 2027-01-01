<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function board(Request $request)
    {
        $user = $request->user();
        $query = Ticket::visibleTo($user)->with(['user', 'assignee'])->latest();

        if ($user?->isStaff() && $request->query('assigned_to') === 'me') {
            $query->where('assigned_to', $user->id);
        }
        if ($user?->isStaff() && $request->query('assigned_to') === 'unassigned') {
            $query->availableTo($user);
        }
        if ($request->filled('support_level')) {
            $query->where('support_level', $request->string('support_level'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }
        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $tickets = $query->get();

        $columns = [
            'open' => $tickets->where('status', 'open')->values(),
            'in_progress' => $tickets->where('status', 'in_progress')->values(),
            'closed' => $tickets->where('status', 'closed')->values(),
        ];

        $stats = [
            'total' => $tickets->count(),
            'open' => $columns['open']->count(),
            'in_progress' => $columns['in_progress']->count(),
            'closed' => $columns['closed']->count(),
        ];

        return view('tickets.board', [
            'columns' => $columns,
            'stats' => $stats,
            'priorities' => Ticket::PRIORITIES,
            'categories' => Ticket::CATEGORIES,
            'supportLevels' => Ticket::SUPPORT_LEVELS,
        ]);
    }

    public function create()
    {
        return view('tickets.create', [
            'priorities' => Ticket::PRIORITIES,
            'categories' => Ticket::CATEGORIES,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => ['required', Rule::in(Ticket::PRIORITIES)],
            'category' => ['required', Rule::in(Ticket::CATEGORIES)],
        ]);

        $ticket = Ticket::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'category' => $validated['category'],
            'status' => 'open',
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('tickets.show', $ticket)->with('success', __('Ticket created successfully.'));
    }

    public function show(Request $request, Ticket $ticket)
    {
        $user = $request->user();
        $this->authorize('view', $ticket);

        $commentsQuery = $ticket->comments()->with('user')->oldest();
        if (!$user || !$user->isStaff()) {
            $commentsQuery->where('is_internal', false);
        }

        $ticket->load(['user', 'assignee']);
        if ($user && $user->isStaff()) {
            $ticket->load('assumptions.user');
        }

        return view('tickets.show', [
            'ticket' => $ticket,
            'comments' => $commentsQuery->get(),
            'statuses' => Ticket::STATUSES,
            'priorities' => Ticket::PRIORITIES,
            'categories' => Ticket::CATEGORIES,
        ]);
    }

    public function update(Request $request, Ticket $ticket)
    {
        $this->authorize('update', $ticket);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Ticket::STATUSES)],
            'priority' => ['required', Rule::in(Ticket::PRIORITIES)],
            'category' => ['required', Rule::in(Ticket::CATEGORIES)],
        ]);

        if ($validated['status'] === 'in_progress' && $ticket->assigned_to === null) {
            return back()->withErrors(['status' => __('A ticket must be assumed before being set to in progress.')]);
        }

        $ticket->update($validated);

        return back()->with('success', __('Ticket updated.'));
    }

    public function assume(Request $request, Ticket $ticket)
    {
        $this->authorize('assume', $ticket);

        $ticket->assumeBy($request->user());

        return back()->with('success', __('Ticket assumed.'));
    }

    public function escalate(Request $request, Ticket $ticket)
    {
        $this->authorize('escalate', $ticket);

        $ticket->escalateBy($request->user());

        return back()->with('success', __('Ticket escalated to L2.'));
    }

    public function storeComment(Request $request, Ticket $ticket)
    {
        $user = $request->user();
        $this->authorize('view', $ticket);

        $validated = $request->validate([
            'content' => 'required|string|max:5000',
            'is_internal' => 'sometimes|boolean',
        ]);

        $isInternal = $user->isStaff() ? $request->boolean('is_internal') : false;

        Comment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'content' => $validated['content'],
            'is_internal' => $isInternal,
        ]);

        return back()->with('success', $isInternal ? __('Internal note added.') : __('Reply added.'));
    }
}
