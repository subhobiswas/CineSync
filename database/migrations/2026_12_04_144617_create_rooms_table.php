<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();

            // Registered user who owns and controls the room
            $table->foreignId('host_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Room information
            $table->string('name', 150);
            $table->uuid('room_unique_id')->unique();
            $table->text('video_url');
            $table->string('video_source', 20)->default('direct');
            $table->enum('join_mode', ['approval', 'automatic'])->default('approval');

            // Room lifecycle: waiting, active, ended
            $table->enum('status', [
                'waiting',
                'active',
                'ended',
            ])->default('waiting');

            // Current video playback state
            $table->enum('playback_status', [
                'playing',
                'paused',
                'stopped',
            ])->default('paused');

            $table->decimal('current_position', 12, 3)->default(0);
            $table->boolean('chat_enabled')->default(true);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();

            $table->timestamps();
            $table->index(['host_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
