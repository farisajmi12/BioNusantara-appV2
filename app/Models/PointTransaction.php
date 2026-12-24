<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointTransaction extends Model
{
    // Tabel hanya punya created_at
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'action_key', 'points', 'reference_type', 'reference_id', 'note', 'created_at',
    ];

    protected $casts = [
        'points'     => 'integer',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
