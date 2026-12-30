<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\BannerResource;
use Filament\Resources\Pages\ManageRecords;

class ManageBanner extends ManageRecords
{
    protected static string $resource = BannerResource::class;

    protected function getHeaderActions(): array
    {
        return [BannerResource::createAction()];
    }
}
