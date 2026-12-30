<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\DispatchResource;
use Filament\Resources\Pages\ListRecords;

class ListDispatch extends ListRecords
{
    protected static string $resource = DispatchResource::class;

    protected static ?string $title = 'Dispatch';
}
