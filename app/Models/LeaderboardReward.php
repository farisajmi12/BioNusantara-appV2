<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaderboardReward extends Model
{
    protected $fillable = [
        'period', 'rank', 'user_id', 'photos_count', 'points', 'prize', 'message', 'sent_at', 'sent_by',
    ];

    protected $casts = [
        'rank'         => 'integer',
        'photos_count' => 'integer',
        'points'       => 'integer',
        'sent_at'      => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
