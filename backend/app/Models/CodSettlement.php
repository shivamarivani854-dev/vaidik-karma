<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodSettlement extends BaseModel
{
    protected $casts = [
        'date' => 'date',
    ];

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'rider_id');
    }

    public function settler(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'settled_by');
    }
}
