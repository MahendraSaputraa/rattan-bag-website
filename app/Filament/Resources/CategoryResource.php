<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-tag';

    protected static string | \UnitEnum | null $navigationGroup = 'Katalog Toko';

    protected static ?string $modelLabel = 'Kategori';

    protected static ?string $pluralModelLabel = 'Kategori';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Kategori')
                    ->description('Kelola nama kategori produk dalam Bahasa Indonesia dan Bahasa Inggris.')
                    ->schema([
                        TextInput::make('name_id')
                            ->label('Nama Kategori (Indonesia)')
                            ->required()
                            ->maxLength(100)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),
                        TextInput::make('name_en')
                            ->label('Nama Kategori (Inggris)')
                            ->nullable()
                            ->maxLength(100)
                            ->helperText('Opsional. Jika dikosongkan, website akan menampilkan nama Bahasa Indonesia.'),
                        TextInput::make('slug')
                            ->label('Alamat URL (Slug)')
                            ->required()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true)
                            ->helperText('Terisi otomatis dari nama Indonesia.'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_id')
                    ->label('Nama (ID)')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name_en')
                    ->label('Nama (EN)')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('products_count')
                    ->counts('products')
                    ->label('Jumlah Produk')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Terakhir Diubah')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
                DeleteAction::make()
                    ->label('Hapus')
                    ->before(function (DeleteAction $action, Category $record): void {
                        if ($record->products()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Kategori tidak dapat dihapus')
                                ->body('Masih ada produk di dalam kategori ini. Pindahkan atau hapus produk terkait terlebih dahulu.')
                                ->send();

                            $action->cancel();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Hapus Terpilih')
                        ->before(function (DeleteBulkAction $action, Collection $records): void {
                            $hasProducts = $records->contains(fn (Category $record): bool => $record->products()->exists());

                            if ($hasProducts) {
                                Notification::make()
                                    ->danger()
                                    ->title('Sebagian kategori tidak dapat dihapus')
                                    ->body('Pastikan kategori yang dipilih tidak memiliki produk.')
                                    ->send();

                                $action->cancel();
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
