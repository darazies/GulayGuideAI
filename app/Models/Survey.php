<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Survey extends Model
{
    protected $fillable = [
        'user_id',
        'exp_years',
        'goal_main',
        'setup',
        'sunlight',
        'watering',
        'plants',
        'challenges',
    ];

    protected $casts = [
        'plants' => 'array',
        'challenges' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
