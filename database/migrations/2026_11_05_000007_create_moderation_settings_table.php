<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengaturan hukuman otomatis yang bisa diubah admin dari halaman Moderasi.
        // Selama kosong, dipakai nilai bawaan di App\Services\ModerationSettings.
        Schema::create('moderation_settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->string('value');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_settings');
    }
};
