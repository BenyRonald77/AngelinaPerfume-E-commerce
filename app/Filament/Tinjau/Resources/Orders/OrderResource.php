<?php

namespace App\Filament\Tinjau\Resources\Orders;

use App\Enums\OrderStatus;
use App\Filament\Tinjau\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Pesanan toko untuk peninjau: hanya dibaca, nama pembeli disamarkan, tanpa alamat, nomor HP, dan email.
 */
class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'Orders';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'order';

    protected static ?string $pluralModelLabel = 'Orders';

    protected static ?string $slug = 'orders';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('items')->with(['payment', 'shipment']))
            ->defaultSort('created_at', 'desc')
            ->description('Orders placed on '.parse_url((string) config('app.url'), PHP_URL_HOST).'. Stock is reserved when an order is placed; unpaid orders are cancelled automatically. '
                .'Customer names are masked for privacy.')
            ->emptyStateHeading('No orders yet')
            ->emptyStateDescription('Orders placed on '.parse_url((string) config('app.url'), PHP_URL_HOST).' appear here.')
            ->columns([
                TextColumn::make('code')
                    ->label('Order')
                    ->searchable()
                    ->fontFamily('mono'),
                TextColumn::make('created_at')
                    ->label('Placed')
                    ->dateTime('j M Y, H:i')
                    ->sortable(),
                TextColumn::make('recipient_name')
                    ->label('Customer')
                    ->formatStateUsing(fn (?string $state) => self::mask($state)),
                TextColumn::make('province')
                    ->label('Province'),
                TextColumn::make('items_count')
                    ->label('Items')
                    ->numeric(),
                TextColumn::make('total')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => self::statusLabel($state))
                    ->color(fn (OrderStatus $state) => $state->getColor()),
                TextColumn::make('payment.status')
                    ->label('Payment (Xendit)')
                    ->formatStateUsing(fn (?string $state) => ucfirst((string) $state))
                    ->placeholder('-'),
                TextColumn::make('shipment.courier')
                    ->label('Courier')
                    ->description(fn (Order $record) => $record->shipment?->tracking_number ? 'Tracking: '.$record->shipment->tracking_number : null)
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $s) => [$s->value => self::statusLabel($s)])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
        ];
    }

    /** "Budi Santoso" menjadi "B*** S***" */
    public static function mask(?string $name): string
    {
        return collect(preg_split('/\s+/', trim((string) $name)) ?: [])
            ->filter()
            ->map(fn (string $word) => mb_substr($word, 0, 1).'***')
            ->join(' ') ?: '-';
    }

    public static function statusLabel(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::MenungguPembayaran => 'Awaiting payment',
            OrderStatus::Lunas => 'Paid',
            OrderStatus::Diproses => 'Processing',
            OrderStatus::Dikirim => 'Shipped',
            OrderStatus::Selesai => 'Completed',
            OrderStatus::Kedaluwarsa => 'Expired',
            OrderStatus::Dibatalkan => 'Cancelled',
            OrderStatus::Retur => 'Returned',
        };
    }
}
