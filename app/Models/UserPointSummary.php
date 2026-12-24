<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPointSummary extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = [
        'user_id', 'total_points', 'verified_observations_count', 'leaderboard_visible', 'last_awarded_at',
    ];

    protected $casts = [
        'total_points'                => 'integer',
        'verified_observations_count' => 'integer',
        'leaderboard_visible'         => 'boolean',
        'last_awarded_at'             => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
