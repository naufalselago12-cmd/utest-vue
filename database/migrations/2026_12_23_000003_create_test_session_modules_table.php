<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_session_modules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('test_session_id')->constrained('test_sessions')->cascadeOnDelete();
            $table->foreignId('test_module_id')->constrained('test_modules')->restrictOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->unsignedInteger('duration_minutes')->default(30);
            $table->decimal('min_score', 8, 2)->nullable();
            $table->json('config')->nullable();
            $table->timestamps();

            $table->unique(['test_session_id', 'test_module_id'], 'tsm_session_module_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_session_modules');
    }
};
