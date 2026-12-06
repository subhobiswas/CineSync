<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');
Route::get('/rooms/create', function () {
    return Inertia::render('Rooms/Create');
})->name('rooms.create');

Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
Route::get('/rooms/{room_unique_id}/playback', [RoomController::class, 'playback'])->name('rooms.playback');
Route::post('/rooms/{room_unique_id}/playback', [RoomController::class, 'updatePlayback'])->name('rooms.playback.update');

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
