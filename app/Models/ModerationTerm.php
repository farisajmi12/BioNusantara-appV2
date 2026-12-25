<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModerationTerm extends Model
{
    public const MATCH_TYPES = ['keyword', 'phrase', 'regex', 'domain'];
    public const CATEGORIES  = ['judol', 'kasar', 'sara', 'spam', 'kontak', 'lainnya'];
    public const ACTIONS     = ['block', 'flag'];

    protected $fillable = [
        'term',
        'match_type',
        'category',
        'action',
        'is_active',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
