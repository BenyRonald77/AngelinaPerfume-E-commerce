<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Pengaturan toko yang dipakai checkout (tabel settings) */
class StoreSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan toko';

    protected static ?string $title = 'Pengaturan toko';

    protected static ?string $slug = 'pengaturan';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            ...collect(Setting::DEFAULTS)->mapWithKeys(fn ($default, $key) => [$key => Setting::int($key)])->all(),
            ...collect(Setting::PROMO_DEFAULTS)->mapWithKeys(fn ($default, $key) => [$key => Setting::get($key)])->all(),
            ...collect(Setting::CONTACT_DEFAULTS)->mapWithKeys(fn ($default, $key) => [$key => Setting::get($key)])->all(),
            'promo_aktif' => Setting::get('promo_aktif') === '1',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Checkout')
                    ->columns(2)
                    ->schema([
                        TextInput::make('packaging_fee')
                            ->label('Biaya extra dus dan bubble wrap')
                            ->prefix('Rp')
                            ->numeric()->integer()->minValue(0)->required(),
                        TextInput::make('packaging_weight_grams')
                            ->label('Berat tambahan extra dus')
                            ->suffix('gram')
                            ->numeric()->integer()->minValue(0)->required(),
                        TextInput::make('payment_window_hours')
                            ->label('Batas waktu bayar')
                            ->suffix('jam')
                            ->numeric()->integer()->minValue(1)->maxValue(72)->required()
                            ->helperText('Pesanan yang belum dibayar lewat batas ini batal otomatis dan stok kembali.'),
                        TextInput::make('low_stock_threshold')
                            ->label('Batas stok menipis')
                            ->suffix('botol')
                            ->numeric()->integer()->minValue(0)->required()
                            ->helperText('Halaman produk menampilkan "Sisa sedikit" di bawah angka ini.'),
                    ]),
                Section::make('Kontak & kebijakan toko')
                    ->description('Tampil di halaman Kontak, Syarat & Ketentuan, dan Kebijakan Pengembalian. Kolom yang kosong tampil sebagai [placeholder].')
                    ->columns(2)
                    ->schema([
                        TextInput::make('kontak_email')->label('Email toko')->email()->maxLength(120),
                        TextInput::make('kontak_jam')->label('Jam operasional')->maxLength(120)->placeholder('Senin–Sabtu, 09.00–17.00 WIB'),
                        Textarea::make('kontak_alamat')->label('Alamat usaha')->rows(3)->maxLength(300)->columnSpanFull(),
                        TextInput::make('refund_hari')
                            ->label('Lama pengembalian dana')
                            ->suffix('hari kerja')
                            ->numeric()->integer()->minValue(1)->maxValue(30)
                            ->helperText('Dipakai di Kebijakan Pengembalian: dana dikembalikan paling lambat sekian hari kerja setelah komplain disetujui.'),
                    ]),
                Section::make('Pop-up promo')
                    ->description('Tab di tepi kiri toko yang terbuka sekali untuk pengunjung baru. Tulis hanya promo yang benar-benar berlaku.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('promo_aktif')->label('Tampilkan pop-up promo')->columnSpanFull(),
                        TextInput::make('promo_label')->label('Tulisan di tab')->maxLength(30)->required(),
                        TextInput::make('promo_judul')->label('Judul')->maxLength(80)->required(),
                        Textarea::make('promo_teks')->label('Isi')->rows(3)->maxLength(240)->columnSpanFull(),
                        TextInput::make('promo_tombol')->label('Tulisan tombol')->maxLength(30),
                        TextInput::make('promo_tautan')->label('Tautan tombol')->maxLength(200)
                            ->helperText('Alamat di situs ini, misalnya /produk?jenis=decant. Kosongkan bila tanpa tombol.')
                            ->rules(['nullable', 'regex:/^\/(?!\/)/']),
                        TextInput::make('promo_catatan')->label('Catatan kecil')->maxLength(60)->placeholder('*S&K berlaku'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        foreach ($this->form->getState() as $key => $value) {
            Setting::put($key, match (true) {
                $key === 'promo_aktif' => $value ? '1' : '0',
                array_key_exists($key, Setting::PROMO_DEFAULTS), array_key_exists($key, Setting::CONTACT_DEFAULTS) => trim((string) $value),
                default => (string) (int) $value,
            });
        }

        Notification::make()->title('Pengaturan disimpan.')->success()->send();
    }
}
