<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\QuoteDeskResource;
use Filament\Resources\Pages\ListRecords;

class ListQuotes extends ListRecords
{
    protected static string $resource = QuoteDeskResource::class;

    protected static ?string $title = 'Quote desk';
}
