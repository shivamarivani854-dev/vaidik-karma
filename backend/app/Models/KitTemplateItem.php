<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitTemplateItem extends BaseModel
{
    public $timestamps = false;

    protected $casts = [
        'is_optional' => 'boolean',
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
