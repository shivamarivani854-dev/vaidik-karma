<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\TicketResource;
use Filament\Resources\Pages\ManageRecords;

class ManageTicket extends ManageRecords
{
    protected static string $resource = TicketResource::class;
}
