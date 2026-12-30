<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasPublicId;

    protected $guarded = [];

    protected $casts = ['deletion_requested_at' => 'datetime'];

    public function pandit(): HasOne
    {
        return $this->hasOne(Pandit::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    public function maskedPhone(): string
    {
        return substr($this->phone, 0, 5).'xxxxx'.substr($this->phone, -3);
    }
}
