<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends BaseModel
{
    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function zones(): HasMany
    {
        return $this->hasMany(Zone::class);
    }
}
