<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerPanditLink extends BaseModel
{
    protected $casts = [
        'last_used_at' => 'datetime',
    ];

    public function pandit(): BelongsTo
    {
        return $this->belongsTo(Pandit::class);
    }
}
