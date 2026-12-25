<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModerationEvent extends Model
{
    // Tabel tidak punya updated_at.
    public $timestamps = false;

    // created_at diisi dari aplikasi (bukan jam database) supaya zona waktunya sama
    // dengan tabel hukuman. Ini penting untuk menghitung pelanggaran.
    protected $fillable = [
        'user_id',
        'observation_id',
        'comment_id',
        'decision',
        'matched_terms',
        'content_excerpt',
        'created_at',
    ];

    protected $casts = [
        'matched_terms' => 'array',
        'created_at'    => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
