<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;

class AppNotification extends BaseModel
{
    use HasPublicId;

    protected $casts = [
        'read_at' => 'datetime',
    ];
}
