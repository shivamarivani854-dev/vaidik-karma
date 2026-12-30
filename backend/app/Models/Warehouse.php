<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Warehouse extends BaseModel
{
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
