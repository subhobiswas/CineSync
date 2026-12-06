<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    /**
     * Attributes that can be mass assigned.
     */
    protected $fillable = [
        'host_id',
        'room_unique_id',
        'name',
        'room_code',
        'video_source',
        'video_url',
        'join_mode',
        'status',
        'playback_status',
        'current_position',
        'chat_enabled',
        'started_at',
        'ended_at',
    ];

    /**
     * Attribute type conversions.
     */
    protected function casts(): array
    {
        return [
            'current_position' => 'float',
            'chat_enabled' => 'boolean',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * Get the user who owns this room.
     */
    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    /**
     * Get all participants belonging to this room.
     */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /**
     * Get currently approved and active participants.
     */
    public function activeParticipants(): HasMany
    {
        return $this->participants()
            ->where('status', 'approved')
            ->whereNull('left_at');
    }
}
