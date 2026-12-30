<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointAdjustment extends BaseModel
{
    public function pandit(): BelongsTo
    {
        return $this->belongsTo(Pandit::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }
}
