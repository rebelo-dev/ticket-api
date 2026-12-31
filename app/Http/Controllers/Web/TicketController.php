<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function board(Request $request)
    {
        $query = Ticket::query()->with(['user', 'assignee'])->latest();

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

        $commentsQuery = $ticket->comments()->with('user')->oldest();
        if (!$user || !$user->isStaff()) {
            $commentsQuery->where('is_internal', false);
        }

        $ticket->load(['user', 'assignee']);

        $agents = User::whereIn('role', ['agent', 'admin'])->orderBy('name')->get();

        return view('tickets.show', [
            'ticket' => $ticket,
            'comments' => $commentsQuery->get(),
            'agents' => $agents,
            'statuses' => Ticket::STATUSES,
            'priorities' => Ticket::PRIORITIES,
            'categories' => Ticket::CATEGORIES,
        ]);
    }

    public function update(Request $request, Ticket $ticket)
    {
        $user = $request->user();
        if (!$user || !$user->isStaff()) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(Ticket::STATUSES)],
            'priority' => ['required', Rule::in(Ticket::PRIORITIES)],
            'category' => ['required', Rule::in(Ticket::CATEGORIES)],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if (!empty($validated['assigned_to'])) {
            $assignee = User::find($validated['assigned_to']);
            if (!$assignee || !$assignee->isStaff()) {
                return back()->withErrors(['assigned_to' => __('Assigned user must be an agent or admin.')]);
            }
        } else {
            $validated['assigned_to'] = null;
        }

        $ticket->update($validated);

        return back()->with('success', __('Ticket updated.'));
    }

    public function storeComment(Request $request, Ticket $ticket)
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->isStaff() && $ticket->user_id !== $user->id) {
            abort(403);
        }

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
