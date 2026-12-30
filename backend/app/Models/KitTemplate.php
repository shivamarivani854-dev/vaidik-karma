<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitTemplate extends BaseModel
{
    use HasPublicId;

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function puja(): BelongsTo
    {
        return $this->belongsTo(Puja::class);
    }

    public function pandit(): BelongsTo
    {
        return $this->belongsTo(Pandit::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(KitTemplateItem::class)->orderBy('sort');
    }
}
