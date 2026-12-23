<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 160)->unique();
            $table->string('phone', 30)->nullable()->index();
            $table->string('nama', 160)->default('');
            $table->date('tgl_lahir')->nullable();
            $table->string('jk', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->string('pendidikan', 100)->nullable();
            $table->string('posisi_dilamar', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
