<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\CampaignResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCampaign extends ManageRecords
{
    protected static string $resource = CampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [CampaignResource::createAction()];
    }
}
