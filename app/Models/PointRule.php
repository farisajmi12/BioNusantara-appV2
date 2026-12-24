<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PointRule extends Model
{
    protected $fillable = ['action_key', 'label', 'points', 'is_active', 'daily_cap'];

    protected $casts = [
        'points'    => 'integer',
        'is_active' => 'boolean',
        'daily_cap' => 'integer',
    ];
}
