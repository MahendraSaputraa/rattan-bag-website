<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static string|\UnitEnum|null $navigationGroup = 'Katalog Toko';

    protected static ?string $modelLabel = 'Produk';

    protected static ?string $pluralModelLabel = 'Produk';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withExists('whatsappOrders');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Produk')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Informasi Utama & Stok')
                            ->schema([
                                Select::make('category_id')
                                    ->label('Kategori')
                                    ->relationship('category', 'name_id')
                                    ->required()
                                    ->searchable()
                                    ->preload(),
                                TextInput::make('code')
                                    ->label('Kode Barang')
                                    ->nullable()
                                    ->maxLength(50)
                                    ->unique(ignoreRecord: true)
                                    ->placeholder('Contoh: BBH-001')
                                    ->helperText('Diisi manual oleh admin. Ditampilkan di samping nama produk.'),
                                TextInput::make('price')
                                    ->label('Harga Normal (Rp)')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->prefix('Rp')
                                    ->required(),
                                TextInput::make('stock')
                                    ->label('Stok Tersedia (Unit)')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->required()
                                    ->helperText('Isi 0 jika barang habis. Perbarui stok di hari yang sama setelah pesanan WhatsApp.'),
                                TextInput::make('weight_grams')
                                    ->label('Perkiraan Berat Paket (gram)')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->nullable()
                                    ->suffix('gram')
                                    ->helperText('Opsional. Untuk membantu pembeli memperkirakan ongkos kirim.'),
                                Toggle::make('is_active')
                                    ->label('Tampilkan di Katalog Publik')
                                    ->default(true),
                                Toggle::make('is_favorite')
                                    ->label('Tampilkan di Produk Favorit')
                                    ->default(false)
                                    ->helperText('Maksimal 6 produk favorit yang ditampilkan di beranda.')
                                    ->rule(static fn (?Product $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                        if (! (bool) $value) {
                                            return;
                                        }

                                        $ignoreId = $record?->exists ? $record->getKey() : null;
                                        if (Product::hasReachedFavoriteLimit($ignoreId)) {
                                            $fail('Sudah ada '.Product::MAX_FAVORITES.' produk favorit. Matikan salah satunya terlebih dahulu.');
                                        }
                                    }),
                                TextInput::make('favorite_order')
                                    ->label('Urutan Favorit')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->nullable()
                                    ->placeholder('Contoh: 1')
                                    ->helperText('Angka terkecil tampil paling depan. Kosongkan jika tidak perlu urutan khusus.'),
                            ])
                            ->columns(2),

                        Tab::make('Bahasa Indonesia (Wajib)')
                            ->schema([
                                TextInput::make('name_id')
                                    ->label('Nama Produk (Indonesia)')
                                    ->required()
                                    ->maxLength(150)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                                        if ($operation === 'create' && filled($state)) {
                                            $set('slug', Str::slug($state));
                                        }
                                    }),
                                TextInput::make('slug')
                                    ->label('Alamat URL (Slug)')
                                    ->required()
                                    ->maxLength(180)
                                    ->unique(ignoreRecord: true),
                                Textarea::make('description_id')
                                    ->label('Deskripsi Produk (Indonesia)')
                                    ->required()
                                    ->rows(4)
                                    ->columnSpanFull(),
                                Textarea::make('cultural_narrative_id')
                                    ->label('Narasi Budaya / Cerita Produk (Indonesia)')
                                    ->required()
                                    ->rows(5)
                                    ->columnSpanFull(),
                                TextInput::make('preorder_lead_time_id')
                                    ->label('Lama Pengerjaan Pre-Order (Indonesia, Opsional)')
                                    ->nullable()
                                    ->maxLength(120)
                                    ->placeholder('Contoh: 7–14 hari kerja')
                                    ->helperText('Opsional. Jika dikosongkan, mengikuti estimasi umum wholesale.')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Tab::make('Bahasa Inggris (Opsional)')
                            ->schema([
                                TextInput::make('name_en')
                                    ->label('Nama Produk (Inggris)')
                                    ->nullable()
                                    ->maxLength(150)
                                    ->helperText('Opsional. Jika dikosongkan, halaman Inggris akan otomatis menampilkan versi Bahasa Indonesia.'),
                                Textarea::make('description_en')
                                    ->label('Deskripsi Produk (Inggris)')
                                    ->nullable()
                                    ->rows(4),
                                Textarea::make('cultural_narrative_en')
                                    ->label('Narasi Budaya (Inggris)')
                                    ->nullable()
                                    ->rows(5),
                                TextInput::make('preorder_lead_time_en')
                                    ->label('Lama Pengerjaan Pre-Order (Inggris, Opsional)')
                                    ->nullable()
                                    ->maxLength(120)
                                    ->placeholder('Example: 7–14 working days'),
                            ]),

                        Tab::make('Galeri Foto')
                            ->schema([
                                Repeater::make('images')
                                    ->label('Foto Produk')
                                    ->relationship('images')
                                    ->orderColumn('sort_order')
                                    ->reorderable()
                                    ->defaultItems(0)
                                    ->addActionLabel('Tambah Foto Produk')
                                    ->schema([
                                        FileUpload::make('image_path')
                                            ->label('Berkas Foto')
                                            ->image()
                                            ->disk('public')
                                            ->directory('products')
                                            ->acceptedFileTypes(['image/jpeg', 'image/png'])
                                            ->maxSize(2048)
                                            ->required()
                                            ->helperText('Format JPG/JPEG/PNG, ukuran maksimal 2 MB. Foto paling atas menjadi foto utama.'),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('primaryImage.image_path')
                    ->label('Foto')
                    ->disk('public')
                    ->square(),
                TextColumn::make('name_id')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label('Kode Barang')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name_id')
                    ->label('Kategori')
                    ->sortable(),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn (int $state): string => 'Rp '.number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('stock')
                    ->label('Stok')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => $state <= 0 ? 'Habis' : "{$state} unit")
                    ->color(fn (int $state): string => $state <= 0 ? 'danger' : ($state <= 5 ? 'warning' : 'success'))
                    ->sortable(),
                ToggleColumn::make('is_favorite')
                    ->label('Favorit')
                    ->sortable()
                    ->authorize(fn (): bool => (bool) auth()->user()?->adminAktif())
                    ->updateStateUsing(function (Product $record, mixed $state): mixed {
                        $nextState = (bool) $state;

                        if ($nextState && ! $record->is_favorite) {
                            $limitMessage = 'Sudah ada '.Product::MAX_FAVORITES.' produk favorit. Matikan salah satunya terlebih dahulu.';

                            $updated = DB::transaction(function () use ($record): bool {
                                if (Product::hasReachedFavoriteLimit($record->getKey(), lock: true)) {
                                    return false;
                                }

                                $record->update(['is_favorite' => true]);

                                return true;
                            });

                            if (! $updated) {
                                Notification::make()
                                    ->warning()
                                    ->title('Batas produk favorit tercapai')
                                    ->body($limitMessage)
                                    ->send();

                                return ['error' => $limitMessage];
                            }

                            return true;
                        }

                        $record->update(['is_favorite' => $nextState]);

                        return $nextState;
                    }),
                TextInputColumn::make('favorite_order')
                    ->label('Urutan Favorit')
                    ->type('number')
                    ->rules(['nullable', 'integer', 'min:1'])
                    ->sortable()
                    ->authorize(fn (): bool => (bool) auth()->user()?->adminAktif()),
                TextColumn::make('stock_updated_at')
                    ->label('Stok Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->relationship('category', 'name_id')
                    ->label('Kategori'),
                TernaryFilter::make('stok_habis')
                    ->label('Status Stok')
                    ->placeholder('Semua Produk')
                    ->trueLabel('Hanya Stok Habis (0)')
                    ->falseLabel('Hanya Stok Tersedia (> 0)')
                    ->queries(
                        true: fn (Builder $query) => $query->where('stock', 0),
                        false: fn (Builder $query) => $query->where('stock', '>', 0),
                    ),
            ])
            ->recordActions([
                Action::make('updateStock')
                    ->label('Perbarui Stok')
                    ->icon('heroicon-o-archive-box')
                    ->color('warning')
                    ->fillForm(fn (Product $record): array => ['stock' => $record->stock])
                    ->schema(fn (Product $record): array => [
                        TextInput::make('stock')
                            ->label('Jumlah Stok Baru (Unit)')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required()
                            ->helperText("Stok saat ini: {$record->stock} unit. Masukkan jumlah stok baru secara manual (isi 0 jika stok habis)."),
                    ])
                    ->action(function (Product $record, array $data): void {
                        $record->update([
                            'stock' => (int) $data['stock'],
                            'stock_updated_at' => now(),
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Stok produk berhasil diperbarui')
                            ->send();
                    }),
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Hapus Terpilih'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
