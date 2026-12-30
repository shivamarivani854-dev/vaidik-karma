<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PanditKycDocument extends BaseModel
{
    protected $casts = [
        'pan_encrypted' => 'encrypted',
    ];

    public function pandit(): BelongsTo
    {
        return $this->belongsTo(Pandit::class);
    }
}
