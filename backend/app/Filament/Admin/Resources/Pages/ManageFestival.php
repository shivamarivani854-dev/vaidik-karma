<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\FestivalResource;
use Filament\Resources\Pages\ManageRecords;

class ManageFestival extends ManageRecords
{
    protected static string $resource = FestivalResource::class;

    protected function getHeaderActions(): array
    {
        return [FestivalResource::createAction()];
    }
}
