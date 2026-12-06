<?php
namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Participant;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Inertia\Inertia;

class RoomController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],

            'video_source' => [
                'required',
                Rule::in([
                    'direct',
                    'hls',
                    'youtube',
                    'vimeo',
                    'embed',
                ]),
            ],

            'video_url' => [
                'required',
                'url',
                'max:2048',
            ],

            'join_mode' => [
                'required',
                Rule::in(['approval', 'automatic']),
            ],

            'chat_enabled' => [
                'required',
                'boolean',
            ],
        ]);

        // Validate video URL against selected source
        $url = parse_url($validated['video_url']);

        $host = strtolower($url['host'] ?? '');
        $path = strtolower($url['path'] ?? '');
        $scheme = strtolower($url['scheme'] ?? '');

        if (!in_array($scheme, ['http', 'https'])) {
            return back()->withErrors([
                'video_url' => 'Only HTTP and HTTPS URLs are allowed.',
            ])->withInput();
        }

        $valid = match ($validated['video_source']) {
            'direct' => preg_match('/\.(mp4|webm)$/i', $path),
            'hls' => str_ends_with($path, '.m3u8'),
            'youtube' => in_array($host, [
                'youtube.com',
                'www.youtube.com',
                'm.youtube.com',
                'youtu.be',
            ]),
            'vimeo' => in_array($host, [
                'vimeo.com',
                'www.vimeo.com',
                'player.vimeo.com',
            ]),
            'embed' => true,
            default => false,
        };

        if (!$valid) {
            return back()->withErrors([
                'video_url' => 'URL does not match the selected video source.',
            ])->withInput();
        }

        $room = Room::create([
            'host_id' => $request->user()->id,
            'name' => $validated['name'],
            'room_unique_id' => Str::uuid()->toString(),
            'video_source' => $validated['video_source'],
            'video_url' => $validated['video_url'],
            'join_mode' => $validated['join_mode'],
            'chat_enabled' => $validated['chat_enabled'],
        ]);

        $this->createHostParticipant($room, $request->user());

        return redirect()->route('rooms.show', $room->room_unique_id)
            ->with('success', 'Your watch party room has been created!');
    }

    public function show(Request $request, string $roomUniqueId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)
            ->firstOrFail();

        $user = $request->user();

        $isHost = $user && (int) $user->id === (int) $room->host_id;
        $participant = $isHost
            ? $this->hostParticipant($room, $user)
            : $this->sessionParticipant($request, $room);

        return Inertia::render('Rooms/Show', [
            'room' => $room,
            'isHost' => $isHost,
            'myParticipant' => $participant ? $this->participantData($participant) : null,
            'participants' => $room->activeParticipants()->get(['id', 'display_name', 'is_host', 'is_muted']),
            'pendingParticipants' => $isHost
                ? $room->participants()->where('status', 'pending')->whereNull('left_at')->get(['id', 'display_name'])
                : [],
            'authUser' => $user
                ? $user->only('id', 'name')
                : null,
        ]);
    }

    public function join(Request $request, string $roomUniqueId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();
        abort_if($room->status === 'ended', 410, 'This room has ended.');
        $data = $request->validate([
            'display_name' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        if ($request->user() && (int) $request->user()->id === (int) $room->host_id) {
            return response()->json(['message' => 'You are already the host.'], 422);
        }

        $existing = $this->sessionParticipant($request, $room);
        if ($existing && in_array($existing->status, ['pending', 'approved'], true)) {
            return response()->json($this->participantData($existing));
        }

        $status = $room->join_mode === 'automatic' ? 'approved' : 'pending';
        $participant = Participant::create([
            'room_id' => $room->id,
            'user_id' => $request->user()?->id,
            'display_name' => $data['display_name'],
            'session_token' => Str::random(64),
            'status' => $status,
            'joined_at' => $status === 'approved' ? now() : null,
        ]);
        $request->session()->put($this->participantSessionKey($room), $participant->session_token);

        return response()->json($this->participantData($participant));
    }

    public function participants(Request $request, string $roomUniqueId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();
        $isHost = $request->user() && (int) $request->user()->id === (int) $room->host_id;
        $participant = $isHost ? $this->hostParticipant($room, $request->user()) : $this->sessionParticipant($request, $room);

        return response()->json([
            'me' => $participant ? $this->participantData($participant) : null,
            'room_status' => $room->status,
            'participants' => $room->activeParticipants()->get(['id', 'display_name', 'is_host', 'is_muted']),
            'pending' => $isHost
                ? $room->participants()->where('status', 'pending')->whereNull('left_at')->get(['id', 'display_name'])
                : [],
        ])->header('Cache-Control', 'no-store');
    }

    public function decideParticipant(Request $request, string $roomUniqueId, int $participantId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();
        abort_if($room->status === 'ended', 410, 'This room has ended.');
        abort_unless($request->user() && (int) $request->user()->id === (int) $room->host_id, 403);
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);
        $participant = $room->participants()->whereKey($participantId)->where('status', 'pending')->firstOrFail();
        $participant->status = $data['status'];
        $participant->joined_at = $data['status'] === 'approved' ? now() : null;
        $participant->save();

        return response()->json($this->participantData($participant));
    }

    public function messages(Request $request, string $roomUniqueId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();
        abort_if($room->status === 'ended', 410, 'This room has ended.');
        abort_unless($room->chat_enabled, 403, 'Chat is disabled for this room.');
        $this->chatParticipant($request, $room);

        $messages = ChatMessage::where('room_id', $room->id)
            ->with('participant:id,display_name')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        return response()->json($messages->map(fn (ChatMessage $message) => [
            'id' => $message->id,
            'participant_id' => $message->participant_id,
            'sender_name' => $message->participant?->display_name ?? 'Guest',
            'message' => $message->message,
            'timestamp' => $message->created_at->toIso8601String(),
        ]))->header('Cache-Control', 'no-store');
    }

    public function sendMessage(Request $request, string $roomUniqueId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();
        abort_if($room->status === 'ended', 410, 'This room has ended.');
        abort_unless($room->chat_enabled, 403, 'Chat is disabled for this room.');
        $participant = $this->chatParticipant($request, $room);
        abort_if($participant->is_muted, 403, 'You are muted in this room.');
        $data = $request->validate(['message' => ['required', 'string', 'max:1000']]);

        $message = ChatMessage::create([
            'room_id' => $room->id,
            'participant_id' => $participant->id,
            'message' => trim($data['message']),
        ]);

        return response()->json([
            'id' => $message->id,
            'participant_id' => $participant->id,
            'sender_name' => $participant->display_name,
            'message' => $message->message,
            'timestamp' => $message->created_at->toIso8601String(),
        ], 201);
    }

    public function deleteMessage(Request $request, string $roomUniqueId, int $messageId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();
        abort_unless($request->user() && (int) $request->user()->id === (int) $room->host_id, 403);

        ChatMessage::where('room_id', $room->id)->whereKey($messageId)->firstOrFail()->delete();

        return response()->noContent();
    }

    public function endRoom(Request $request, string $roomUniqueId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();
        abort_unless($request->user() && (int) $request->user()->id === (int) $room->host_id, 403);

        if ($room->status !== 'ended') {
            $room->status = 'ended';
            $room->playback_status = 'stopped';
            $room->ended_at = now();
            $room->save();
        }

        return response()->json(['status' => $room->status, 'ended_at' => $room->ended_at]);
    }

    public function muteParticipant(Request $request, string $roomUniqueId, int $participantId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();
        abort_if($room->status === 'ended', 410, 'This room has ended.');
        abort_unless($request->user() && (int) $request->user()->id === (int) $room->host_id, 403);
        $data = $request->validate(['muted' => ['required', 'boolean']]);
        $participant = $room->activeParticipants()->whereKey($participantId)->where('is_host', false)->firstOrFail();
        $participant->is_muted = $data['muted'];
        $participant->save();

        return response()->json($this->participantData($participant));
    }

    private function createHostParticipant(Room $room, $user): Participant
    {
        return $room->participants()->firstOrCreate(
            ['is_host' => true],
            [
                'user_id' => $user->id,
                'display_name' => mb_substr($user->name, 0, 50),
                'session_token' => Str::random(64),
                'status' => 'approved',
                'joined_at' => now(),
            ]
        );
    }

    private function hostParticipant(Room $room, $user): Participant
    {
        return $this->createHostParticipant($room, $user);
    }

    private function participantSessionKey(Room $room): string
    {
        return 'room-participant-' . $room->id;
    }

    private function sessionParticipant(Request $request, Room $room): ?Participant
    {
        $token = $request->session()->get($this->participantSessionKey($room));
        if (!$token)
            return null;

        return $room->participants()->where('session_token', $token)->whereNull('left_at')->first();
    }

    private function participantData(Participant $participant): array
    {
        return $participant->only('id', 'display_name', 'status', 'is_host', 'is_muted');
    }

    private function chatParticipant(Request $request, Room $room): Participant
    {
        if ($request->user() && (int) $request->user()->id === (int) $room->host_id) {
            return $this->hostParticipant($room, $request->user());
        }

        $participant = $this->sessionParticipant($request, $room);
        abort_unless($participant && $participant->status === 'approved', 403, 'Join the room before using chat.');

        return $participant;
    }

    public function playback(string $roomUniqueId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();
        $position = (float) $room->current_position;

        if ($room->playback_status === 'playing' && $room->updated_at) {
            $position += $room->updated_at->diffInSeconds(now());
        }

        return response()->json([
            'status' => $room->playback_status,
            'position' => $position,
            'updated_at' => $room->updated_at?->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    public function updatePlayback(Request $request, string $roomUniqueId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();
        abort_if($room->status === 'ended', 410, 'This room has ended.');

        abort_unless($request->user() && (int) $request->user()->id === (int) $room->host_id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['playing', 'paused', 'stopped'])],
            'position' => ['required', 'numeric', 'min:0', 'max:999999999'],
        ]);

        $room->playback_status = $validated['status'];
        $room->current_position = $validated['position'];
        $room->save();

        return response()->json([
            'status' => $room->playback_status,
            'position' => (float) $room->current_position,
            'updated_at' => $room->updated_at?->toIso8601String(),
        ]);
    }
}
