<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Puja extends BaseModel
{
    protected $casts = [
        'is_active' => 'boolean',
        'is_solemn' => 'boolean',
    ];

    public function kits(): HasMany
    {
        return $this->hasMany(KitTemplate::class);
    }

    public function defaultKit(): HasOne
    {
        return $this->hasOne(KitTemplate::class)->where('is_default', true)->whereNull('pandit_id');
    }
}
