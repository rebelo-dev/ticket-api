<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Ticket;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request, Ticket $ticket)
    {
        $this->authorize('view', $ticket);

        $query = $ticket->comments()->with('user:id,name,email,role')->latest();

        if (!$request->user()->isStaff()) {
            $query->where('is_internal', false);
        }

        return $query->get();
    }

    public function store(Request $request, Ticket $ticket)
    {
        $this->authorize('view', $ticket);

        $validated = $request->validate([
            'content' => 'required|string|max:5000',
            'is_internal' => 'sometimes|boolean',
        ]);

        $isInternal = $request->user()->isStaff() ? (bool) ($validated['is_internal'] ?? false) : false;

        $comment = Comment::create([
            'content' => $validated['content'],
            'is_internal' => $isInternal,
            'user_id' => $request->user()->id,
            'ticket_id' => $ticket->id,
        ]);

        return response()->json($comment->load('user:id,name,email,role'), 201);
    }

    public function show(Request $request, Comment $comment)
    {
        $comment->load(['user:id,name,email,role', 'ticket']);

        $this->authorize('view', $comment->ticket);

        if ($comment->is_internal && !$request->user()->isStaff()) {
            abort(403, 'Forbidden.');
        }

        return $comment;
    }

    public function destroy(Request $request, Comment $comment)
    {
        $comment->delete();

        return response()->json(['message' => 'Deleted.']);
    }
}
