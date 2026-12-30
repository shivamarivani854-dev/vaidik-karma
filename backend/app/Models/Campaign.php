<?php

namespace App\Models;

class Campaign extends BaseModel
{
    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
        'multiplier' => 'float',
    ];
}
