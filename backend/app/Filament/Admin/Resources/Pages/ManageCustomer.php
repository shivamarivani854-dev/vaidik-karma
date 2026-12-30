<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Filament\Admin\Resources\CustomerResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCustomer extends ManageRecords
{
    protected static string $resource = CustomerResource::class;
}
