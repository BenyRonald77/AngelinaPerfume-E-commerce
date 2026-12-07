<?php

namespace App\Filament\Tinjau\Pages;

use App\Filament\Tinjau\Widgets\SystemStats;
use BackedEnum;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;

/** Halaman awal peninjau: ringkasan sistem toko yang sedang berjalan */
class Overview extends Dashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Overview';

    protected static ?string $title = 'System overview';

    public function getSubheading(): ?string
    {
        return 'Live e-commerce and order management system for the Shopee seller '.\App\Support\Brand::name().' ('.config('app.url').'). '
            .'This reviewer account is read-only, and customer personal data is masked.';
    }

    public function getWidgets(): array
    {
        return [SystemStats::class];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
