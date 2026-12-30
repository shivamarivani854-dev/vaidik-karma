<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointWallet extends BaseModel
{
    public function pandit(): BelongsTo
    {
        return $this->belongsTo(Pandit::class);
    }
}
