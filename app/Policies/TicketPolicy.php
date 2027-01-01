<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    // Guests can view tickets on the public web board; the API requires a token.
    public function view(?User $user, Ticket $ticket): bool
    {
        if (!$user || $user->isAdmin()) {
            return true;
        }

        if ($user->isAgent()) {
            return $ticket->support_level === 'l1' || $ticket->escalated_by === $user->id;
        }

        return $ticket->user_id === $user->id;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || ($user->isAgent() && $ticket->support_level === 'l1');
    }

    public function assume(User $user, Ticket $ticket): bool
    {
        return $this->update($user, $ticket)
            && $ticket->status !== 'closed'
            && $ticket->assigned_to !== $user->id;
    }

    public function escalate(User $user, Ticket $ticket): bool
    {
        return $user->isAgent()
            && $ticket->support_level === 'l1'
            && $ticket->status !== 'closed';
    }
}
