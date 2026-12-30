<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** The API only ever shows this id, so order and user numbers cannot be guessed. */
trait HasPublicId
{
    protected static function bootHasPublicId(): void
    {
        static::creating(fn ($m) => $m->public_id ??= (string) Str::ulid());
    }

    public static function findPublic(?string $id): ?static
    {
        return $id ? static::query()->where('public_id', $id)->first() : null;
    }
}
