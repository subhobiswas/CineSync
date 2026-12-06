<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = ['room_id', 'participant_id', 'message'];

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }
}
