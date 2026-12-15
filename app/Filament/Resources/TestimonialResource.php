<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Testimonial;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Katalog Toko';

    protected static ?string $modelLabel = 'Testimoni Pembeli';

    protected static ?string $pluralModelLabel = 'Testimoni Pembeli';

    protected static ?int $navigationSort = 4;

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
                            ->default(5)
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

                Section::make('Isi Testimoni')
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
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('buyer_name')
                    ->label('Nama Pembeli')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('buyer_role_id')
                    ->label('Keterangan')
                    ->placeholder('-'),
                TextColumn::make('rating')
                    ->label('Rating')
                    ->formatStateUsing(fn (int $state): string => "{$state}/5")
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->sortable(),
            ])
            ->recordActions([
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
