<?php

namespace App\Models;

class OtpRequest extends BaseModel
{
    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];
}
