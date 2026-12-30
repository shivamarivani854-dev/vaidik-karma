<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RuleVersion extends BaseModel
{
    protected $casts = [
        'rules' => 'array',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
}
