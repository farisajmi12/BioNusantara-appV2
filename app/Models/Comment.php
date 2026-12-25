<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    use SoftDeletes;

    public const STATUS_VISIBLE = 'visible';
    public const STATUS_PENDING = 'pending_review';
    public const STATUS_HIDDEN  = 'hidden';

    protected $fillable = [
        'observation_id',
        'user_id',
        'body',
        'status',
        'moderation_flags',
        'hidden_by',
        'hidden_reason',
    ];

    protected $casts = [
        'moderation_flags' => 'array',
    ];

    public function observation(): BelongsTo
    {
        return $this->belongsTo(Observation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hiddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CommentReport::class);
    }
}
