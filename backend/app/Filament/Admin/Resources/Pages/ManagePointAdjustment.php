<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\PointAdjustmentResource;
use Filament\Resources\Pages\ManageRecords;

class ManagePointAdjustment extends ManageRecords
{
    protected static string $resource = PointAdjustmentResource::class;

    protected function getHeaderActions(): array
    {
        return [PointAdjustmentResource::createAction()];
    }
}
