<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointCredit extends BaseModel
{
    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function pandit(): BelongsTo
    {
        return $this->belongsTo(Pandit::class);
    }
}
