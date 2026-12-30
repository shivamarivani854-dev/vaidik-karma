<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlotCapacity extends BaseModel
{
    protected $table = 'slot_capacity';

    protected $casts = [
        'is_paused' => 'boolean',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function slotTemplate(): BelongsTo
    {
        return $this->belongsTo(SlotTemplate::class);
    }
}
