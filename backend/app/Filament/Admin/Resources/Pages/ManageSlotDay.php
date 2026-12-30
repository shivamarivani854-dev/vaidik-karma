<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\SlotDayResource;
use Filament\Resources\Pages\ManageRecords;

class ManageSlotDay extends ManageRecords
{
    protected static string $resource = SlotDayResource::class;

    protected function getHeaderActions(): array
    {
        return [SlotDayResource::createAction()];
    }
}
