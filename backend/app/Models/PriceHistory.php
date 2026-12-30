<?php

namespace App\Models;

class PriceHistory extends BaseModel
{
    protected $table = 'price_history';

    public $timestamps = false;

    protected $casts = [
        'effective_from' => 'datetime',
    ];
}
