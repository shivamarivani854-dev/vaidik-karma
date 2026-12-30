<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delivery extends BaseModel
{
    protected $casts = [
        'otp_encrypted' => 'encrypted',
        'delivered_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'rider_id');
    }
}
