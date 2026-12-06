<?php
namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        return redirect()->route('rooms.show', $room->room_unique_id)
            ->with('success', 'Your watch party room has been created!');
    }

    public function show(string $roomUniqueId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)
            ->firstOrFail();

        $user = Auth::user();

        $isHost = $user && (int) $user->id === (int) $room->host_id;
        return Inertia::render('Rooms/Show', [
            'room' => $room,
            'isHost' => $isHost,
            'authUser' => $user
                ? $user->only('id', 'name')
                : null,
        ]);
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
        ]);
    }

    public function updatePlayback(Request $request, string $roomUniqueId)
    {
        $room = Room::where('room_unique_id', $roomUniqueId)->firstOrFail();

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
