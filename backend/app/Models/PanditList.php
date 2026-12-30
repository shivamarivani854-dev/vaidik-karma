<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PanditList extends BaseModel
{
    use HasPublicId;

    protected $casts = [
        'puja_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function pandit(): BelongsTo
    {
        return $this->belongsTo(Pandit::class);
    }

    public function puja(): BelongsTo
    {
        return $this->belongsTo(Puja::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PanditListItem::class)->orderBy('sort');
    }

    public function attributions(): HasMany
    {
        return $this->hasMany(OrderAttribution::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'active' && (! $this->expires_at || $this->expires_at->isFuture());
    }
}
