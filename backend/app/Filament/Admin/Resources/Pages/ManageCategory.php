<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\CategoryResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCategory extends ManageRecords
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CategoryResource::createAction()];
    }
}
