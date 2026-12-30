<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\KitResource;
use Filament\Resources\Pages\ManageRecords;

class ManageKit extends ManageRecords
{
    protected static string $resource = KitResource::class;

    protected function getHeaderActions(): array
    {
        return [KitResource::createAction()->modalWidth('5xl')];
    }
}
