<?php

namespace App\Filament\Resources\NotivGoEvents;

use App\Filament\Resources\NotivGoEvents\Pages\ManageNotivGoEvents;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\NotivGoEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Notifikasi uang masuk dari HP toko (NotivGo) dan hasil pencocokannya. "Tidak cocok" dan "Perlu dicek"
 * dicocokkan admin dengan mutasi DANA lalu pesanan ditandai lunas manual dari halaman pesanan.
 */
class NotivGoEventResource extends Resource
{
    protected static ?string $model = NotivGoEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?string $navigationLabel = 'Pembayaran QRIS masuk';

    protected static ?string $modelLabel = 'pembayaran QRIS';

    protected static ?string $pluralModelLabel = 'Pembayaran QRIS masuk';

    protected static ?string $slug = 'qris-masuk';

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
            ->modifyQueryUsing(fn ($query) => $query->with('order'))
            ->defaultSort('id', 'desc')
            ->description('Notifikasi uang masuk dari HP toko lewat NotivGo. Yang "Tidak cocok" atau "Perlu dicek" dicek di mutasi DANA, lalu pesanannya ditandai lunas dari halaman pesanan.')
            ->columns([
                TextColumn::make('captured_at')->label('Waktu')->dateTime('j M Y, H.i')->sortable(),
                TextColumn::make('amount')->label('Nominal')->money('IDR', locale: 'id')->sortable(),
                TextColumn::make('app_name')->label('Aplikasi'),
                TextColumn::make('result')->label('Hasil')->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => match ($state) {
                        'lunas' => 'success',
                        'perlu dicek', 'tidak cocok', 'setelah batal' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('order.code')->label('Pesanan')
                    ->url(fn (NotivGoEvent $record) => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null),
            ])
            ->filters([
                SelectFilter::make('result')->label('Hasil')->options([
                    'lunas' => 'Lunas', 'perlu dicek' => 'Perlu dicek', 'tidak cocok' => 'Tidak cocok',
                    'setelah batal' => 'Setelah batal', 'bukan pembayaran' => 'Bukan pembayaran',
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageNotivGoEvents::route('/')];
    }
}
