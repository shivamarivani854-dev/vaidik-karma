<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ListUpload extends BaseModel
{
    use HasPublicId;

    protected $casts = [
        'files' => 'array',
        'puja_at' => 'datetime',
        'sla_due_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function puja(): BelongsTo
    {
        return $this->belongsTo(Puja::class);
    }

    public function pandit(): BelongsTo
    {
        return $this->belongsTo(Pandit::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'assigned_to');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    /** The one quote the customer can act on: the newest that was sent. */
    public function liveQuote(): ?Quote
    {
        return $this->quotes()->where('status', '!=', 'draft')->orderByDesc('version')->first();
    }
}
