<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Testimonial;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Katalog Toko';

    protected static ?string $modelLabel = 'Testimoni Pembeli';

    protected static ?string $pluralModelLabel = 'Testimoni Pembeli';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $jumlah = Testimonial::query()
            ->where('status', Testimonial::STATUS_PENDING)
            ->count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pembeli')
                    ->schema([
                        TextInput::make('buyer_name')
                            ->label('Nama Pembeli / Mitra')
                            ->required()
                            ->maxLength(120),
                        Select::make('rating')
                            ->label('Penilaian (Bintang)')
                            ->options([
                                5 => '5 Bintang',
                                4 => '4 Bintang',
                                3 => '3 Bintang',
                                2 => '2 Bintang',
                                1 => '1 Bintang',
                            ])
                            ->required(),
                        Select::make('product_id')
                            ->label('Produk yang Dibeli')
                            ->relationship('product', 'name_id')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Select::make('status')
                            ->label('Status Persetujuan')
                            ->options([
                                Testimonial::STATUS_PENDING => 'Menunggu',
                                Testimonial::STATUS_APPROVED => 'Disetujui',
                                Testimonial::STATUS_REJECTED => 'Ditolak',
                            ])
                            ->default(Testimonial::STATUS_APPROVED)
                            ->required(),
                        TextInput::make('buyer_role_id')
                            ->label('Keterangan / Kota (Indonesia)')
                            ->nullable()
                            ->maxLength(150)
                            ->placeholder('Contoh: Pemilik Butik, Jakarta'),
                        TextInput::make('buyer_role_en')
                            ->label('Keterangan / Kota (Inggris)')
                            ->nullable()
                            ->maxLength(150)
                            ->placeholder('Contoh: Boutique Owner, Jakarta'),
                        TextInput::make('sort_order')
                            ->label('Urutan Tampil')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0),
                        Toggle::make('is_active')
                            ->label('Tampilkan di Website')
                            ->default(true),
                    ])
                    ->columns(2),

                Section::make('Isi Testimoni & Foto')
                    ->schema([
                        Textarea::make('content_id')
                            ->label('Testimoni (Indonesia)')
                            ->required()
                            ->rows(4),
                        Textarea::make('content_en')
                            ->label('Testimoni (Inggris, Opsional)')
                            ->nullable()
                            ->rows(4)
                            ->helperText('Jika dikosongkan, halaman Inggris otomatis menampilkan versi Bahasa Indonesia.'),
                        FileUpload::make('photos')
                            ->label('Foto Testimoni')
                            ->image()
                            ->multiple()
                            ->maxFiles(4)
                            ->maxSize(5120)
                            ->disk('public')
                            ->directory('testimoni')
                            ->visibility('public')
                            ->reorderable()
                            ->openable()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('buyer_name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('rating')
                    ->label('Penilaian')
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', max(1, min(5, $state))).str_repeat('☆', max(0, 5 - max(1, min(5, $state)))))
                    ->color('warning')
                    ->sortable(),
                TextColumn::make('content_id')
                    ->label('Isi')
                    ->limit(50)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->searchable(),
                ImageColumn::make('photos')
                    ->label('Foto')
                    ->disk('public')
                    ->circular()
                    ->stacked()
                    ->limit(3)
                    ->limitedRemainingText()
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Testimonial::STATUS_APPROVED => 'Disetujui',
                        Testimonial::STATUS_REJECTED => 'Ditolak',
                        default => 'Menunggu',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        Testimonial::STATUS_APPROVED => 'success',
                        Testimonial::STATUS_REJECTED => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->toggleable(),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        Testimonial::STATUS_PENDING => 'Menunggu',
                        Testimonial::STATUS_APPROVED => 'Disetujui',
                        Testimonial::STATUS_REJECTED => 'Ditolak',
                    ]),
            ])
            ->recordActions([
                Action::make('setujui')
                    ->label('Setujui')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Testimonial $record): bool => $record->status !== Testimonial::STATUS_APPROVED)
                    ->action(function (Testimonial $record): void {
                        $record->update(['status' => Testimonial::STATUS_APPROVED]);

                        Notification::make()
                            ->success()
                            ->title('Testimoni disetujui')
                            ->send();
                    }),
                Action::make('tolak')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Testimonial $record): bool => $record->status !== Testimonial::STATUS_REJECTED)
                    ->action(function (Testimonial $record): void {
                        $record->update(['status' => Testimonial::STATUS_REJECTED]);

                        Notification::make()
                            ->info()
                            ->title('Testimoni ditolak')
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
            'index' => Pages\ListTestimonials::route('/'),
            'create' => Pages\CreateTestimonial::route('/create'),
            'edit' => Pages\EditTestimonial::route('/{record}/edit'),
        ];
    }
}
