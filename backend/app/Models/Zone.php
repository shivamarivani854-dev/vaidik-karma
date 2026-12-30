<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Zone extends BaseModel
{
    protected $casts = [
        'polygon' => 'array',
        'pincodes' => 'array',
        'is_active' => 'boolean',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
