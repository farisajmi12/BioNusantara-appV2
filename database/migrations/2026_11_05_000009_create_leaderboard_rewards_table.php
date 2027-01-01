<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pemenang bulanan yang sudah "dikunci" beserta status pengiriman email hadiah
        Schema::create('leaderboard_rewards', function (Blueprint $table) {
            $table->id();
            $table->string('period', 7); // format YYYY-MM
            $table->unsignedTinyInteger('rank');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('photos_count');
            $table->integer('points');
            $table->string('prize')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['period', 'rank']);
            $table->unique(['period', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_rewards');
    }
};
