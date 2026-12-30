<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Database\Eloquent\Model;

/** Draws initials here, so staff names are never sent to an outside avatar site. */
class Initials implements AvatarProvider
{
    public function get(Model $record): string
    {
        $letters = collect(explode(' ', (string) $record->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');

        return 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64"><rect width="64" height="64" fill="#0E4A38"/><text x="32" y="41" font-family="Mukta,sans-serif" font-size="26" font-weight="600" fill="#fff" text-anchor="middle">'.e($letters).'</text></svg>');
    }
}
