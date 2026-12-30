<?php

namespace App\Models;

class Consent extends BaseModel
{
    protected $casts = [
        'granted_at' => 'datetime',
        'withdrawn_at' => 'datetime',
    ];
}
