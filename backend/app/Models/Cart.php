<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends BaseModel
{
    protected $casts = [
        'pandit_removed' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pandit(): BelongsTo
    {
        return $this->belongsTo(Pandit::class);
    }

    public function puja(): BelongsTo
    {
        return $this->belongsTo(Puja::class);
    }

    public function sourceList(): BelongsTo
    {
        return $this->belongsTo(PanditList::class, 'source_list_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }
}
