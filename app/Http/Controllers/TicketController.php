<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Ticket::visibleTo($user)->with(['user:id,name,email,role', 'assignee:id,name,email,role'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }
        if ($request->filled('support_level')) {
            $query->where('support_level', $request->string('support_level'));
        }
        if ($request->assigned_to === 'me') {
            $query->where('assigned_to', $user->id);
        }
        if ($user->isStaff() && $request->query('assigned_to') === 'unassigned') {
            $query->availableTo($user);
        }

        return $query->paginate(15);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => ['nullable', Rule::in(Ticket::PRIORITIES)],
            'category' => ['nullable', Rule::in(Ticket::CATEGORIES)],
        ]);

        $ticket = Ticket::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'priority' => $validated['priority'] ?? 'medium',
            'category' => $validated['category'] ?? 'other',
            'status' => 'open',
            'user_id' => $request->user()->id,
        ]);

        return response()->json($ticket->load(['user:id,name,email,role', 'assignee:id,name,email,role']), 201);
    }

    public function show(Request $request, Ticket $ticket)
    {
        $user = $request->user();
        $this->authorize('view', $ticket);

        $ticket->load(['user:id,name,email,role', 'assignee:id,name,email,role']);
        if ($user->isStaff()) {
            $ticket->load('assumptions.user:id,name,email,role');
        }

        $commentsQuery = $ticket->comments()->with('user:id,name,email,role')->latest();
        if (!$user->isStaff()) {
            $commentsQuery->where('is_internal', false);
        }
        $ticket->setRelation('comments', $commentsQuery->get());

        return $ticket;
    }

    public function update(Request $request, Ticket $ticket)
    {
        $this->authorize('update', $ticket);

        $validated = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(Ticket::STATUSES)],
            'priority' => ['sometimes', 'required', Rule::in(Ticket::PRIORITIES)],
            'category' => ['sometimes', 'required', Rule::in(Ticket::CATEGORIES)],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
        ]);

        if (($validated['status'] ?? $ticket->status) === 'in_progress' && $ticket->assigned_to === null) {
            return response()->json([
                'message' => 'A ticket must be assumed before being set to in progress.'
            ], 422);
        }

        $ticket->update($validated);

        return $ticket->load(['user:id,name,email,role', 'assignee:id,name,email,role']);
    }

    public function assume(Request $request, Ticket $ticket)
    {
        $this->authorize('assume', $ticket);

        $ticket->assumeBy($request->user());

        return $ticket->load(['user:id,name,email,role', 'assignee:id,name,email,role', 'assumptions.user']);
    }

    public function escalate(Request $request, Ticket $ticket)
    {
        $this->authorize('escalate', $ticket);

        $ticket->escalateBy($request->user());

        return $ticket->load(['user:id,name,email,role', 'assignee:id,name,email,role', 'assumptions.user']);
    }

    public function destroy(Request $request, Ticket $ticket)
    {
        $ticket->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}
