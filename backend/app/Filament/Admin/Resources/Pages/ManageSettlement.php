<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\SettlementResource;
use Filament\Resources\Pages\ManageRecords;

class ManageSettlement extends ManageRecords
{
    protected static string $resource = SettlementResource::class;

    protected function getHeaderActions(): array
    {
        return [SettlementResource::createAction()];
    }
}
