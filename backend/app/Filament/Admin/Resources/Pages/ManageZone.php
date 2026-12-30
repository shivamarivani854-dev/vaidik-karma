<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\ZoneResource;
use Filament\Resources\Pages\ManageRecords;

class ManageZone extends ManageRecords
{
    protected static string $resource = ZoneResource::class;

    protected function getHeaderActions(): array
    {
        return [ZoneResource::createAction()];
    }
}
