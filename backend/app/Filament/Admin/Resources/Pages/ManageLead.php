<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\LeadResource;
use Filament\Resources\Pages\ManageRecords;

class ManageLead extends ManageRecords
{
    protected static string $resource = LeadResource::class;
}
