<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempt_module_states', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('test_attempt_id')->constrained('test_attempts')->cascadeOnDelete();
            $table->foreignId('test_session_module_id')->constrained('test_session_modules')->cascadeOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->json('answers')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->boolean('passed')->nullable();
            $table->json('result_summary')->nullable();
            $table->timestamps();

            $table->unique(['test_attempt_id', 'test_session_module_id'], 'ams_attempt_session_module_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_module_states');
    }
};
