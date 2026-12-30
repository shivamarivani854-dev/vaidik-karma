<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\PujaResource;
use Filament\Resources\Pages\ManageRecords;

class ManagePuja extends ManageRecords
{
    protected static string $resource = PujaResource::class;

    protected function getHeaderActions(): array
    {
        return [PujaResource::createAction()];
    }
}
