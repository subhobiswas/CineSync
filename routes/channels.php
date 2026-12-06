<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Room;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('rooms.{roomUniqueId}', function ($user, string $roomUniqueId) {
    $room = Room::where('room_unique_id', $roomUniqueId)
        ->where('chat_enabled', true)
        ->where('status', '!=', 'ended')
        ->first();

    if (!$room) {
        return false;
    }

    if ($user && (int) $user->id === (int) $room->host_id) {
        return true;
    }

    $token = request()->session()->get('room-participant-' . $room->id);

    return $token && $room->participants()
        ->where('session_token', $token)
        ->where('status', 'approved')
        ->whereNull('left_at')
        ->exists();
});
