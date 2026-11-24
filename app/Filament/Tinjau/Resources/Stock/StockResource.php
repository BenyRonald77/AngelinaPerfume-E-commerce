<?php

namespace App\Filament\Tinjau\Resources\Stock;

use App\Filament\Tinjau\Resources\Stock\Pages\ListStock;
use App\Models\ProductVariant;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Produk dan stok per SKU beserta Item ID dan Model ID Shopee; hanya dibaca */
class StockResource extends Resource
{
    protected static ?string $model = ProductVariant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Products & Stock';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'SKU';

    protected static ?string $pluralModelLabel = 'Products & Stock';

    protected static ?string $slug = 'stock';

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
            ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true)->with(['product.shopeeListings', 'aroma', 'size']))
            ->defaultSort('sku')
            ->description('Every SKU (variant × size) keeps its Shopee Item ID and Model ID, imported from Shopee Seller Centre. '
                .'These IDs link each SKU to the same item on Shopee for stock and order sync through the Shopee Open Platform API.')
            ->columns([
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono'),
                TextColumn::make('product.name')
                    ->label('Product')
                    ->description(fn (ProductVariant $record) => $record->aroma?->name)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('size.label')
                    ->label('Size')
                    ->placeholder('-'),
                TextColumn::make('price')
                    ->label('Price')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('stock')
                    ->label('Stock')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('shopee_item_id')
                    ->label('Shopee Item ID')
                    ->state(fn (ProductVariant $record) => $record->product?->shopeeListings->pluck('shopee_product_id')->filter()->join(', ') ?: null)
                    ->placeholder('-')
                    ->fontFamily('mono')
                    ->wrap(),
                TextColumn::make('shopee_variation_id')
                    ->label('Shopee Model ID')
                    ->placeholder('-')
                    ->searchable()
                    ->fontFamily('mono'),
            ])
            ->filters([
                TernaryFilter::make('shopee')
                    ->label('Linked to Shopee')
                    ->queries(
                        true: fn (Builder $q) => $q->whereNotNull('shopee_variation_id'),
                        false: fn (Builder $q) => $q->whereNull('shopee_variation_id'),
                    ),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStock::route('/'),
        ];
    }
}
