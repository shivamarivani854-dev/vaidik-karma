<?php

namespace App\Providers\Filament;

use App\Filament\Support\PanelDefaults;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return PanelDefaults::apply($panel->default()->id('admin')->path('admin'))
            ->brandName('Vaidik Karma')
            ->profile()
            // In production every staff member must set up an authenticator app at first login.
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()], isRequired: app()->isProduction())
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\Filament\Admin\Widgets')
            ->pages([Dashboard::class])
            // Daily work stays open. Things set up once in a while stay folded until needed.
            ->navigationGroups([
                ...array_map(fn ($g) => NavigationGroup::make($g), ['Daily work', 'Customers', 'Pandits', 'Money']),
                ...array_map(fn ($g) => NavigationGroup::make($g)->collapsed(), ['Catalog', 'Delivery setup', 'App content', 'Settings']),
            ])
            // The photo of the list stays in view while the quote is typed.
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new HtmlString('<style>@media(min-width:1024px){.vk-stay{position:sticky;top:5rem;max-height:calc(100vh - 6rem);overflow:auto}}</style>'));
    }
}
