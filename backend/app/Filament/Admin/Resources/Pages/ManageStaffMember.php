<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\StaffMemberResource;
use Filament\Resources\Pages\ManageRecords;

class ManageStaffMember extends ManageRecords
{
    protected static string $resource = StaffMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [StaffMemberResource::createAction()];
    }
}
