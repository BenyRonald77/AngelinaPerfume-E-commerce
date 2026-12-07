<?php

namespace App\Filament\Tinjau\Pages;

use App\Models\Payment;
use App\Models\ProductShopeeListing;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\Xendit;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Integrasi sistem toko untuk peninjau Shopee Open Platform. Status diambil dari konfigurasi server
 * dan isi database yang sebenarnya, bukan teks tetap: yang belum aktif ditulis belum aktif.
 */
class Integrations extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static ?string $navigationLabel = 'Integrations';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Integrations';

    protected static ?string $slug = 'integrations';

    public function getSubheading(): ?string
    {
        return 'External systems connected to the '.\App\Support\Brand::name().' web store.';
    }

    public function content(Schema $schema): Schema
    {
        // Sama dengan Overview: hanya SKU aktif
        $mapped = ProductVariant::where('is_active', true)->whereNotNull('shopee_variation_id')->count();
        $xenditKey = (string) config('services.xendit.secret_key');
        $xenditMode = str_starts_with($xenditKey, 'xnd_production') ? 'Live mode' : 'Test mode';

        return $schema->components([
            Section::make('Shopee')
                ->description('The full catalog and stock were imported from the official Shopee Seller Centre mass-update exports (basic, sales, media and shipping info). '
                    .'Each SKU stores its Shopee Item ID and Model ID, so stock and orders can be matched one-to-one with the Shopee shop.')
                ->columns(3)
                ->schema([
                    self::entry('shopee_status', 'Status', 'Connected (Seller Centre import)', 'success'),
                    self::entry('shopee_items', 'Shopee listings linked', number_format(ProductShopeeListing::count())),
                    self::entry('shopee_models', 'SKUs with Shopee Model ID', number_format($mapped)),
                    self::entry('shopee_import', 'Stock records from import', number_format(StockMovement::where('reason', 'impor')->count())),
                    self::entry('shopee_api', 'Shopee Open Platform API', 'Pending app approval', 'warning'),
                    self::entry('shopee_plan', 'Planned API use', 'Stock sync (product / update_stock) and order sync (order / get_order_list, get_order_detail)')
                        ->columnSpan(3),
                ]),
            Section::make('Xendit payment gateway')
                ->description('Customers pay web store orders through Xendit invoices (virtual account, e-wallet, QRIS). Payment status is updated by a verified webhook.')
                ->columns(3)
                ->schema([
                    self::entry('xendit_status', 'Status', Xendit::enabled() ? 'Connected' : 'Not configured', Xendit::enabled() ? 'success' : 'gray'),
                    self::entry('xendit_mode', 'Mode', Xendit::enabled() ? $xenditMode : '-'),
                    self::entry('xendit_paid', 'Paid invoices', number_format(Payment::where('status', Payment::PAID)->count())),
                ]),
            Section::make('Customer accounts and notifications')
                ->columns(3)
                ->schema([
                    self::entry('google', 'Google Sign-In', filled(config('services.google.client_id')) ? 'Connected' : 'Not configured',
                        filled(config('services.google.client_id')) ? 'success' : 'gray'),
                    self::entry('mail', 'Order emails (SMTP)', config('mail.default') === 'smtp' ? 'Connected' : 'Not configured',
                        config('mail.default') === 'smtp' ? 'success' : 'gray'),
                    self::entry('store', 'Web store', 'Live at '.config('app.url'), 'success'),
                ]),
        ]);
    }

    private static function entry(string $name, string $label, string $value, ?string $color = null): TextEntry
    {
        $entry = TextEntry::make($name)->label($label)->state($value);

        return $color ? $entry->badge()->color($color) : $entry;
    }
}
