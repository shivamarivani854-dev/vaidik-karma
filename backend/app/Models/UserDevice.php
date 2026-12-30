<?php

namespace App\Models;

class UserDevice extends BaseModel
{
    protected $casts = [
        'last_seen_at' => 'datetime',
    ];
}
