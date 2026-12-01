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
        Schema::create('moderation_terms', function (Blueprint $table) {
            $table->id();
            $table->string('term');
            $table->string('match_type', 30); // keyword, phrase, regex, domain
            $table->string('category', 30); // judol, kasar, sara, spam, kontak, lainnya
            $table->string('action', 30); // block, flag
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['term', 'match_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moderation_terms');
    }
};

