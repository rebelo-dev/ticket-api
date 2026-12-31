<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Ticket::query()->with(['user:id,name,email,role', 'assignee:id,name,email,role'])
            ->latest();

        if (!$request->user()->isStaff()) {
            $query->where('user_id', $request->user()->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('assigned_to') && $request->user()->isStaff()) {
            if ($request->assigned_to === 'unassigned') {
                $query->whereNull('assigned_to');
            } elseif ($request->assigned_to === 'me') {
                $query->where('assigned_to', $request->user()->id);
            }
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
        $this->authorizeTicketView($request, $ticket);

        $ticket->load(['user:id,name,email,role', 'assignee:id,name,email,role']);

        $commentsQuery = $ticket->comments()->with('user:id,name,email,role')->latest();
        if (!$request->user()->isStaff()) {
            $commentsQuery->where('is_internal', false);
        }

        $ticket->setRelation('comments', $commentsQuery->get());

        return $ticket;
    }

    public function update(Request $request, Ticket $ticket)
    {
        if (!$request->user()->isStaff()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(Ticket::STATUSES)],
            'priority' => ['sometimes', 'required', Rule::in(Ticket::PRIORITIES)],
            'category' => ['sometimes', 'required', Rule::in(Ticket::CATEGORIES)],
            'assigned_to' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
        ]);

        if (array_key_exists('assigned_to', $validated) && $validated['assigned_to'] !== null) {
            $assignee = User::find($validated['assigned_to']);
            if (!$assignee || !$assignee->isStaff()) {
                return response()->json([
                    'message' => 'Assigned user must be an agent or admin.'
                ], 422);
            }
        }

        $ticket->fill($validated);
        $ticket->save();

        return $ticket->load(['user:id,name,email,role', 'assignee:id,name,email,role']);
    }

    public function destroy(Request $request, Ticket $ticket)
    {
        $ticket->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    private function authorizeTicketView(Request $request, Ticket $ticket): void
    {
        if ($request->user()->isStaff()) {
            return;
        }

        abort_if($ticket->user_id !== $request->user()->id, 403, 'Forbidden.');
    }
}
