<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends BaseModel
{
    use HasPublicId;

    protected $casts = [
        'sent_at' => 'datetime',
        'valid_until' => 'datetime',
    ];

    public function upload(): BelongsTo
    {
        return $this->belongsTo(ListUpload::class, 'list_upload_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class)->orderBy('sort');
    }

    public function isOpen(): bool
    {
        return $this->status === 'sent' && $this->valid_until?->isFuture();
    }
}
