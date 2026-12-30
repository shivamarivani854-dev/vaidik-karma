<?php

namespace App\Providers\Filament;

use App\Filament\Rider\Pages\Deliveries;
use App\Filament\Support\PanelDefaults;
use Filament\Panel;
use Filament\PanelProvider;

class RiderPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return PanelDefaults::apply($panel->id('rider')->path('rider'))
            ->brandName('Vaidik Karma Rider')
            ->topNavigation()
            ->pages([Deliveries::class]);
    }
}
