<?php

namespace App\Filament\Tinjau\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductShopeeListing;
use App\Models\ProductVariant;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Angka nyata dari database toko, untuk peninjau Shopee Open Platform */
class SystemStats extends StatsOverviewWidget
{
    // Angka langsung tampil saat halaman terbuka, tidak dimuat belakangan
    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $skus = ProductVariant::where('is_active', true)->count();
        $mapped = ProductVariant::where('is_active', true)->whereNotNull('shopee_variation_id')->count();
        $paid = [OrderStatus::Lunas, OrderStatus::Diproses, OrderStatus::Dikirim, OrderStatus::Selesai];

        return [
            Stat::make('Products', number_format(Product::visible()->count()))
                ->description('Listed on '.parse_url((string) config('app.url'), PHP_URL_HOST)),
            Stat::make('Active SKUs', number_format($skus))
                ->description(number_format((int) ProductVariant::where('is_active', true)->sum('stock')).' units in stock'),
            Stat::make('SKUs linked to Shopee', number_format($mapped))
                ->description(($skus ? round($mapped / $skus * 100) : 0).'% have a Shopee Model ID')
                ->color('success'),
            Stat::make('Shopee listings linked', number_format(ProductShopeeListing::count()))
                ->description('Shopee Item IDs imported from Seller Centre'),
            Stat::make('Web store orders', number_format(Order::count()))
                ->description(number_format(Order::whereIn('status', $paid)->count()).' paid'),
            Stat::make('Online payments (Xendit)', number_format(Payment::where('status', Payment::PAID)->count()))
                ->description('Paid invoices'),
        ];
    }
}
