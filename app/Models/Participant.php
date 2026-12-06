<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Participant extends Model
{
    /**
     * Attributes that can be mass assigned.
     */
    protected $fillable = [
        'room_id',
        'user_id',
        'display_name',
        'session_token',
        'is_host',
        'is_muted',
        'status',
        'joined_at',
        'left_at',
    ];

    /**
     * Attribute type conversions.
     */
    protected function casts(): array
    {
        return [
            'is_host'   => 'boolean',
            'is_muted'  => 'boolean',
            'joined_at' => 'datetime',
            'left_at'   => 'datetime',
        ];
    }

    /**
     * Get the room associated with this participant.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Get the registered user.
     * Returns null for anonymous guests.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
