<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserRestriction extends Model
{
    public const TYPE_MUTE = 'mute'; // tidak bisa berkomentar
    public const TYPE_BAN  = 'ban';  // akun tidak bisa dipakai sama sekali

    protected $table = 'user_comment_restrictions';

    protected $fillable = [
        'user_id',
        'type',
        'reason',
        'starts_at',
        'ends_at',
        'created_by', // null = dibuat otomatis oleh sistem
        'lifted_at',
        'lifted_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at'   => 'datetime',
        'lifted_at' => 'datetime',
    ];

    /** Hukuman yang masih berlaku: belum dicabut dan belum habis waktunya. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('lifted_at')
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function isActive(): bool
    {
        return $this->lifted_at === null && ($this->ends_at === null || $this->ends_at->isFuture());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lifter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lifted_by');
    }
}
