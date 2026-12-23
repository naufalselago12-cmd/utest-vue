<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('test_session_id')->constrained('test_sessions')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('email', 160);
            $table->string('phone', 30)->nullable();
            $table->string('token', 64)->unique();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['test_session_id', 'email'], 'si_session_email_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_invitations');
    }
};
