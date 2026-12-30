<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends BaseModel
{
    use HasPublicId;

    protected $casts = [
        'details' => 'encrypted:array',
        'preferred_at' => 'datetime',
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
}
