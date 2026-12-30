<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\SlotResource;
use Filament\Resources\Pages\ManageRecords;

class ManageSlot extends ManageRecords
{
    protected static string $resource = SlotResource::class;

    protected function getHeaderActions(): array
    {
        return [SlotResource::createAction()];
    }
}
