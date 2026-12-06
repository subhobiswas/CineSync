<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\RoomController;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (Request $request) {
    $user = $request->user();
    $rooms = $user
        ? Room::query()
            ->where('host_id', $user->id)
            ->withCount('activeParticipants')
            ->latest()
            ->get()
        : collect();

    return Inertia::render('Welcome', [
        'rooms' => $rooms,
        'authenticated' => (bool) $user,
    ]);
})->name('home');
Route::get('/rooms/create', function () {
    return Inertia::render('Rooms/Create');
})->name('rooms.create');

Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
Route::get('/rooms/{room_unique_id}/playback', [RoomController::class, 'playback'])->name('rooms.playback');
Route::post('/rooms/{room_unique_id}/playback', [RoomController::class, 'updatePlayback'])->name('rooms.playback.update');
Route::post('/rooms/{room_unique_id}/end', [RoomController::class, 'endRoom'])->name('rooms.end');
Route::post('/rooms/{room_unique_id}/join', [RoomController::class, 'join'])->name('rooms.join');
Route::get('/rooms/{room_unique_id}/participants', [RoomController::class, 'participants'])->name('rooms.participants');
Route::post('/rooms/{room_unique_id}/participants/{participant_id}', [RoomController::class, 'decideParticipant'])->name('rooms.participants.decide');
Route::get('/rooms/{room_unique_id}/messages', [ChatController::class, 'index'])->name('rooms.messages');
Route::post('/rooms/{room_unique_id}/messages', [ChatController::class, 'store'])->name('rooms.messages.store');
Route::delete('/rooms/{room_unique_id}/messages/{message_id}', [ChatController::class, 'destroy'])->name('rooms.messages.delete');
Route::post('/rooms/{room_unique_id}/participants/{participant_id}/mute', [ChatController::class, 'muteParticipant'])->name('rooms.participants.mute');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login-form');
Route::post('/login', [AuthController::class, 'login'])->name('login');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');

Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.store');


// Public invitation link and room page
Route::get('/rooms/{room_unique_id}', [RoomController::class, 'show'])->name('rooms.show');
