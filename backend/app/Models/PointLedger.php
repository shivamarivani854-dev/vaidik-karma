<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointLedger extends BaseModel
{
    protected $table = 'point_ledger';

    public $timestamps = false;

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function pandit(): BelongsTo
    {
        return $this->belongsTo(Pandit::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
