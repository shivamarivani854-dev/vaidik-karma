<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\ProductResource;
use Filament\Resources\Pages\ManageRecords;

class ManageProduct extends ManageRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [ProductResource::createAction()->modalWidth('7xl')];
    }
}
