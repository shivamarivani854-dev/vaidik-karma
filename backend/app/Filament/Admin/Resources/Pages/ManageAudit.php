<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\AuditResource;
use Filament\Resources\Pages\ManageRecords;

class ManageAudit extends ManageRecords
{
    protected static string $resource = AuditResource::class;
}
