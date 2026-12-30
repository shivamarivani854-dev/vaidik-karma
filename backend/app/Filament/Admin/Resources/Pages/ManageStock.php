<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\StockResource;
use Filament\Resources\Pages\ManageRecords;

class ManageStock extends ManageRecords
{
    protected static string $resource = StockResource::class;
}
