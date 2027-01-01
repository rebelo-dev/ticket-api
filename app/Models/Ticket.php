<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'status',
        'priority',
        'category',
        'support_level',
        'user_id',
        'assigned_to',
        'escalated_by',
    ];

    protected $attributes = ['support_level' => 'l1'];

    public const STATUSES = ['open', 'in_progress', 'closed'];
    public const PRIORITIES = ['low', 'medium', 'high'];
    public const CATEGORIES = ['account', 'network', 'software', 'hardware', 'other'];
    public const SUPPORT_LEVELS = ['l1', 'l2'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function escalatedBy()
    {
        return $this->belongsTo(User::class, 'escalated_by');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function assumptions()
    {
        return $this->hasMany(TicketAssumption::class)->latest('id');
    }

    // List version of TicketPolicy::view(): keep both in sync.
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        if (!$user || $user->isAdmin()) {
            return;
        }

        if ($user->isAgent()) {
            $query->where(fn ($q) => $q->where('support_level', 'l1')->orWhere('escalated_by', $user->id));
        } else {
            $query->where('user_id', $user->id);
        }
    }

    // Tickets the given agent/admin can pick up.
    public function scopeAvailableTo(Builder $query, User $user): void
    {
        $query->whereNull('assigned_to')->where('status', '!=', 'closed');

        if ($user->isAgent()) {
            $query->where('support_level', 'l1');
        }
    }

    public function assumeBy(User $user): void
    {
        $this->update(['assigned_to' => $user->id]);
        $this->assumptions()->create([
            'user_id' => $user->id,
            'support_level' => $this->support_level,
        ]);
    }

    public function escalateBy(User $user): void
    {
        $this->update([
            'support_level' => 'l2',
            'assigned_to' => null,
            'escalated_by' => $user->id,
            'status' => 'open',
        ]);
    }
}
