<?php

namespace App\Http\Controllers;

use App\Events\ChatMessageDeleted;
use App\Events\ChatMessageSent;
use App\Models\ChatMessage;
use App\Models\Participant;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ChatController extends Controller
{
    public function index(Request $request, string $roomUniqueId)
    {
        $room = $this->findOpenChatRoom($roomUniqueId);
        $this->participant($request, $room);

        $messages = ChatMessage::query()
            ->where('room_id', $room->id)
            ->with('participant:id,display_name')
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (ChatMessage $message) => $this->messageData($message));

        return response()->json($messages)->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, string $roomUniqueId)
    {
        $room = $this->findOpenChatRoom($roomUniqueId);
        $participant = $this->participant($request, $room);
        abort_if($participant->is_muted, 403, 'You are muted in this room.');

        $rawMessage = $request->input('message');
        if (is_string($rawMessage)) {
            $request->merge(['message' => trim(strip_tags($rawMessage))]);
        }

        $data = $request->validate(['message' => ['required', 'string', 'max:1000']]);
        $rateLimitKey = "chat-message:{$room->id}:{$participant->id}";

        if (RateLimiter::tooManyAttempts($rateLimitKey, 10)) {
            return response()->json([
                'message' => 'You are sending messages too quickly. Please wait before trying again.',
                'retry_after' => RateLimiter::availableIn($rateLimitKey),
            ], 429);
        }

        RateLimiter::hit($rateLimitKey, 60);

        $message = ChatMessage::create([
            'room_id' => $room->id,
            'participant_id' => $participant->id,
            'message' => $data['message'],
        ]);

        $payload = $this->messageData($message->load('participant:id,display_name'));
        broadcast(new ChatMessageSent($room->room_unique_id, $payload));

        return response()->json($payload, Response::HTTP_CREATED);
    }

    public function destroy(Request $request, string $roomUniqueId, int $messageId)
    {
        $room = $this->findOpenChatRoom($roomUniqueId);
        abort_unless($request->user() && (int) $request->user()->id === (int) $room->host_id, 403);

        ChatMessage::query()->where('room_id', $room->id)->whereKey($messageId)->firstOrFail()->delete();
        broadcast(new ChatMessageDeleted($room->room_unique_id, $messageId));

        return response()->noContent();
    }

    public function muteParticipant(Request $request, string $roomUniqueId, int $participantId)
    {
        $room = $this->findOpenChatRoom($roomUniqueId);
        abort_unless($request->user() && (int) $request->user()->id === (int) $room->host_id, 403);
        $data = $request->validate(['muted' => ['required', 'boolean']]);
        $participant = $room->activeParticipants()->whereKey($participantId)->where('is_host', false)->firstOrFail();
        $participant->is_muted = $data['muted'];
        $participant->save();

        return response()->json($participant->only('id', 'display_name', 'status', 'is_host', 'is_muted'));
    }

    private function findOpenChatRoom(string $roomUniqueId): Room
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();
        abort_if($room->status === 'ended', 410, 'This room has ended.');
        abort_unless($room->chat_enabled, 403, 'Chat is disabled for this room.');

        return $room;
    }

    private function participant(Request $request, Room $room): Participant
    {
        if ($request->user() && (int) $request->user()->id === (int) $room->host_id) {
            return $room->participants()->where('is_host', true)->firstOrFail();
        }

        $token = $request->session()->get('room-participant-' . $room->id);
        $participant = $token
            ? $room->participants()->where('session_token', $token)->whereNull('left_at')->first()
            : null;

        abort_unless($participant && $participant->status === 'approved', 403, 'Join the room before using chat.');

        return $participant;
    }

    private function messageData(ChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'participant_id' => $message->participant_id,
            'sender_name' => $message->participant?->display_name ?? 'Guest',
            'message' => $message->message,
            'timestamp' => $message->created_at->toIso8601String(),
        ];
    }
}
