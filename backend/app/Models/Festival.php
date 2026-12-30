<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Festival extends BaseModel
{
    protected $casts = [
        'date' => 'date',
    ];

    public function puja(): BelongsTo
    {
        return $this->belongsTo(Puja::class);
    }
}
