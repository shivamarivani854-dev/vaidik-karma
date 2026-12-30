<?php

namespace App\Filament\Support;

use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PanelDefaults
{
    // Same green and red as the mobile app, see mobile/src/theme/tokens.js.
    private const GREEN = [50 => '#F1F6F3', 100 => '#DDEBE3', 200 => '#BCD8CA', 300 => '#8FBCA6', 400 => '#125C46', 500 => '#0F513E', 600 => '#0E4A38', 700 => '#0B3F30', 800 => '#08362A', 900 => '#062A21', 950 => '#041C16'];

    private const RED = [50 => '#FDF2F3', 100 => '#FBE6E8', 200 => '#F5C6CB', 300 => '#EB97A1', 400 => '#C9253F', 500 => '#BE1C36', 600 => '#B5162F', 700 => '#971227', 800 => '#7A0F20', 900 => '#5E0B18', 950 => '#3A060E'];

    public static function apply(Panel $panel): Panel
    {
        return $panel
            ->login()
            ->authGuard('admin')
            ->colors(['primary' => self::GREEN, 'success' => self::GREEN, 'warning' => Color::hex('#D99A00'), 'danger' => self::RED])
            ->font('Mukta', url: asset('fonts/mukta/mukta.css'), provider: LocalFontProvider::class)
            ->defaultAvatarProvider(Initials::class)
            ->maxContentWidth('full')
            ->darkMode(false)
            ->middleware([
                EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, AuthenticateSession::class, ShareErrorsFromSession::class,
                PreventRequestForgery::class, SubstituteBindings::class, DisableBladeIconComponents::class, DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
