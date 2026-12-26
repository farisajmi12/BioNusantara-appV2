<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * VERSI RINGKAS. Ganti isi file migration lama dengan yang ini
 * (aman diubah karena belum pernah dijalankan).
 *
 * Yang dihapus dari versi sebelumnya:
 *   - parent_id      : balasan bertingkat tidak dibutuhkan untuk kolom komentar biasa
 *                      (kalau nanti mau fitur balasan, tambahkan lewat migration baru).
 *   - edited_at      : belum ada fitur edit komentar.
 *   - index user_id  : tidak perlu, foreign key di MySQL sudah membuat index sendiri.
 *   - status 'removed': sama fungsinya dengan softDeletes, jadi cukup satu mekanisme.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('observation_id')->constrained('observations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');

            // visible        = tampil untuk umum
            // pending_review = ditahan filter, menunggu ditinjau admin
            // hidden         = disembunyikan admin
            $table->string('status', 30)->default('visible');

            // Kata/pola yang memicu penahanan (untuk ditampilkan ke admin)
            $table->json('moderation_flags')->nullable();

            $table->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('hidden_reason')->nullable();

            $table->timestamps();
            $table->softDeletes(); // user menghapus komentarnya sendiri

            // Dipakai untuk menampilkan daftar komentar per observasi
            $table->index(['observation_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};


