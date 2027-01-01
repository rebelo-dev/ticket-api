<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketAssumption extends Model
{
    protected $fillable = ['ticket_id', 'user_id', 'support_level'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
