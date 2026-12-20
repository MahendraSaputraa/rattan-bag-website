<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WhatsappOrderResource\Pages;
use App\Models\WhatsappOrder;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class WhatsappOrderResource extends Resource
{
    protected static ?string $model = WhatsappOrder::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|\UnitEnum|null $navigationGroup = 'Katalog Toko';

    protected static ?string $modelLabel = 'Pesanan WhatsApp';

    protected static ?string $pluralModelLabel = 'Pesanan WhatsApp';

    protected static ?int $navigationSort = 3;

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
        return $record instanceof WhatsappOrder && $record->status === WhatsappOrder::STATUS_CANCELLED;
    }

    public static function canDeleteAny(): bool
    {
        return true;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = WhatsappOrder::query()->pending()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product.name_id')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product.code')
                    ->label('Kode Barang')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label('Jumlah')
                    ->formatStateUsing(fn (int $state): string => "{$state} unit")
                    ->sortable(),
                TextColumn::make('estimated_total')
                    ->label('Estimasi')
                    ->formatStateUsing(fn (int $state): string => 'Rp '.number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('source')
                    ->label('Sumber')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        WhatsappOrder::SOURCE_CALCULATOR => 'Kalkulator',
                        default => 'Detail Produk',
                    })
                    ->color(fn (string $state): string => $state === WhatsappOrder::SOURCE_CALCULATOR ? 'info' : 'gray'),
                TextColumn::make('locale')
                    ->label('Bahasa')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->color('gray'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        WhatsappOrder::STATUS_CONFIRMED => 'Jadi Beli',
                        WhatsappOrder::STATUS_CANCELLED => 'Batal',
                        default => 'Menunggu',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        WhatsappOrder::STATUS_CONFIRMED => 'success',
                        WhatsappOrder::STATUS_CANCELLED => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Waktu Klik')
                    ->dateTime('d M Y, H.i')
                    ->sortable(),
                TextColumn::make('confirmed_at')
                    ->label('Waktu Konfirmasi')
                    ->dateTime('d M Y, H.i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        WhatsappOrder::STATUS_PENDING => 'Menunggu',
                        WhatsappOrder::STATUS_CONFIRMED => 'Jadi Beli',
                        WhatsappOrder::STATUS_CANCELLED => 'Batal',
                    ]),
                SelectFilter::make('source')
                    ->label('Sumber')
                    ->options([
                        WhatsappOrder::SOURCE_DETAIL => 'Detail Produk',
                        WhatsappOrder::SOURCE_CALCULATOR => 'Kalkulator',
                    ]),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->label('Jadi Beli')
                    ->icon('heroicon-o-check-circle')
                    ->color('warning')
                    ->visible(fn (WhatsappOrder $record): bool => $record->status === WhatsappOrder::STATUS_PENDING)
                    ->action(function (WhatsappOrder $record): void {
                        $record->update([
                            'status' => WhatsappOrder::STATUS_CONFIRMED,
                            'confirmed_at' => now(),
                        ]);

                        $productName = $record->product?->name_id ?? 'Produk';
                        $updateStockUrl = ProductResource::getUrl('index', ['update_stock' => $record->product_id]);

                        Notification::make()
                            ->warning()
                            ->title('Pengingat Perbarui Stok')
                            ->body("Kurangi stok {$productName} sebanyak {$record->quantity} unit")
                            ->persistent()
                            ->actions([
                                Action::make('updateStock')
                                    ->label('Perbarui Stok')
                                    ->button()
                                    ->color('warning')
                                    ->url($updateStockUrl),
                            ])
                            ->send();
                    }),
                Action::make('cancel')
                    ->label('Batal')
                    ->icon('heroicon-o-x-circle')
                    ->color('gray')
                    ->visible(fn (WhatsappOrder $record): bool => $record->status === WhatsappOrder::STATUS_PENDING)
                    ->action(function (WhatsappOrder $record): void {
                        $record->update([
                            'status' => WhatsappOrder::STATUS_CANCELLED,
                            'confirmed_at' => now(),
                        ]);

                        Notification::make()
                            ->info()
                            ->title('Pesanan ditandai Batal')
                            ->body('Stok produk tidak berubah.')
                            ->send();
                    }),
                DeleteAction::make()
                    ->label('Hapus')
                    ->visible(fn (WhatsappOrder $record): bool => $record->status === WhatsappOrder::STATUS_CANCELLED),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deleteCancelledSelected')
                        ->label('Hapus Pesanan Batal Terpilih')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Hapus Pesanan Batal Terpilih?')
                        ->modalDescription('Hanya pesanan berstatus Batal yang akan dihapus permanen. Pesanan Menunggu atau Jadi Beli tidak akan terhapus.')
                        ->modalSubmitActionLabel('Ya, Hapus')
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records): void {
                            $deleted = 0;

                            foreach ($records as $record) {
                                if ($record instanceof WhatsappOrder && $record->status === WhatsappOrder::STATUS_CANCELLED) {
                                    $record->delete();
                                    $deleted++;
                                }
                            }

                            Notification::make()
                                ->success()
                                ->title($deleted > 0 ? "{$deleted} pesanan batal berhasil dihapus" : 'Tidak ada pesanan batal yang dipilih')
                                ->send();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWhatsappOrders::route('/'),
        ];
    }
}
