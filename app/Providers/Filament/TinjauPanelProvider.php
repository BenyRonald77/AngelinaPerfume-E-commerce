<?php

namespace App\Providers\Filament;

use App\Http\Middleware\UseEnglishLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel hanya-baca untuk peninjau Shopee Open Platform, dalam bahasa Inggris. Menampilkan sistem toko
 * yang sedang berjalan (produk, stok, pesanan, integrasi) tanpa tombol ubah dan tanpa data pribadi pembeli.
 * Sengaja terpisah dari /admin: akun peninjau tidak bisa membuka menu admin.
 */
class TinjauPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('tinjau')
            ->path('tinjau')
            ->login()
            // Sesi login terpisah dari toko dan /admin (config/auth.php guard "tinjau")
            ->authGuard('tinjau')
            ->brandName(fn () => \App\Support\Brand::name().' Commerce')
            ->favicon('/favicon-32.png?v=3')
            ->colors([
                'primary' => Color::hex('#3B2A25'),
                'gray' => Color::Stone,
            ])
            ->discoverPages(in: app_path('Filament/Tinjau/Pages'), for: 'App\Filament\Tinjau\Pages')
            ->discoverResources(in: app_path('Filament/Tinjau/Resources'), for: 'App\Filament\Tinjau\Resources')
            ->discoverWidgets(in: app_path('Filament/Tinjau/Widgets'), for: 'App\Filament\Tinjau\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                UseEnglishLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
