<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('test_session_id')->constrained('test_sessions')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('participants')->cascadeOnDelete();
            $table->foreignId('session_invitation_id')->nullable()->constrained('session_invitations')->nullOnDelete();
            $table->string('attempt_token', 64)->unique();
            $table->string('status', 30)->default('verified')->index();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->json('webcam_photos')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->unique(['test_session_id', 'participant_id'], 'ta_session_participant_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_attempts');
    }
};
