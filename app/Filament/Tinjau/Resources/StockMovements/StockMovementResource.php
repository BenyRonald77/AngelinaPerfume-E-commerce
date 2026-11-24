<?php

namespace App\Filament\Tinjau\Resources\StockMovements;

use App\Enums\StockReason;
use App\Filament\Tinjau\Resources\StockMovements\Pages\ListStockMovements;
use App\Models\StockMovement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Riwayat pergerakan stok per SKU (impor Shopee, pesanan, pembatalan, penyesuaian); hanya dibaca */
class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $navigationLabel = 'Stock Movements';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'stock movement';

    protected static ?string $pluralModelLabel = 'Stock Movements';

    protected static ?string $slug = 'stock-movements';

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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['variant.product']))
            ->defaultSort('created_at', 'desc')
            ->description('Every stock change is logged per SKU: the initial import from Shopee Seller Centre, orders, cancellations, returns and manual adjustments.')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('j M Y, H:i')
                    ->sortable(),
                TextColumn::make('variant.sku')
                    ->label('SKU')
                    ->description(fn (StockMovement $record) => $record->variant?->product?->name)
                    ->searchable()
                    ->fontFamily('mono'),
                TextColumn::make('reason')
                    ->label('Reason')
                    ->badge()
                    ->formatStateUsing(fn (StockReason $state) => self::reasonLabel($state)),
                TextColumn::make('change')
                    ->label('Change')
                    ->formatStateUsing(fn (int $state) => $state > 0 ? "+{$state}" : (string) $state)
                    ->color(fn (int $state) => $state < 0 ? 'danger' : 'success'),
                TextColumn::make('stock_after')
                    ->label('Stock after')
                    ->numeric(),
            ])
            ->filters([
                SelectFilter::make('reason')
                    ->label('Reason')
                    ->options(collect(StockReason::cases())->mapWithKeys(fn (StockReason $r) => [$r->value => self::reasonLabel($r)])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockMovements::route('/'),
        ];
    }

    public static function reasonLabel(StockReason $reason): string
    {
        return match ($reason) {
            StockReason::Impor => 'Import from Shopee Seller Centre',
            StockReason::Penyesuaian => 'Manual adjustment',
            StockReason::Pesanan => 'Order',
            StockReason::Batal => 'Order cancelled',
            StockReason::Retur => 'Return',
        };
    }
}
