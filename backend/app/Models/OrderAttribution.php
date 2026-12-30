<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderAttribution extends BaseModel
{
    protected $casts = [
        'flags' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function pandit(): BelongsTo
    {
        return $this->belongsTo(Pandit::class);
    }

    public function list(): BelongsTo
    {
        return $this->belongsTo(PanditList::class, 'pandit_list_id');
    }
}
