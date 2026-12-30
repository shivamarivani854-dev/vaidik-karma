<?php

namespace App\Models;

class WebhookEvent extends BaseModel
{
    protected $casts = [
        'payload' => 'array',
        'processed_at' => 'datetime',
    ];
}
