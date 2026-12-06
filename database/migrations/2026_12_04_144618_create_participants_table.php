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
        Schema::create('participants', function (Blueprint $table) {

            $table->id();
            // Room to which the participant belongs
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();

            // Registered user ID; NULL for anonymous guests
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Participant display information
            $table->string('display_name', 50);

            // Secure token identifying an anonymous room session
            $table->string('session_token', 64)->unique();

            // Participant permissions and moderation
            $table->boolean('is_host')->default(false);
            $table->boolean('is_muted')->default(false);

            // Join approval status
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

            // Participant activity timestamps
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();

            $table->timestamps();

            // index
            $table->index(['room_id', 'status']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('participants')->cascadeOnDelete();
            $table->text('message');
            $table->timestamps();
            $table->index(['room_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('participants');
    }
};
