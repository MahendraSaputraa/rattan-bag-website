<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WhatsappOrderResource\Pages;
use App\Filament\Support\FormPenjualan;
use App\Models\Product;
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
use Illuminate\Support\Facades\DB;

class WhatsappOrderResource extends Resource
{
    protected static ?string $model = WhatsappOrder::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|\UnitEnum|null $navigationGroup = 'Katalog Toko';

    protected static ?string $modelLabel = 'Pesanan & Penjualan';

    protected static ?string $pluralModelLabel = 'Pesanan & Penjualan';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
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
                TextColumn::make('total_paid')
                    ->label('Total Dibayar')
                    ->formatStateUsing(fn (WhatsappOrder $record): ?string => $record->formattedTotalPaid())
                    ->weight('semibold')
                    ->color('warning')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('source')
                    ->label('Sumber')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => WhatsappOrder::sourceLabel($state))
                    ->color(fn (string $state): string => match ($state) {
                        WhatsappOrder::SOURCE_CALCULATOR, WhatsappOrder::SOURCE_CART => 'info',
                        WhatsappOrder::SOURCE_STORE => 'success',
                        WhatsappOrder::SOURCE_WHATSAPP => 'primary',
                        WhatsappOrder::SOURCE_INSTAGRAM => 'warning',
                        default => 'gray',
                    }),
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
                TextColumn::make('sold_at')
                    ->label('Tanggal Penjualan')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('sales_note')
                    ->label('Catatan')
                    ->placeholder('-')
                    ->limit(40)
                    ->tooltip(fn (?string $state): ?string => $state),
                TextColumn::make('locale')
                    ->label('Bahasa')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Waktu Klik')
                    ->dateTime('d M Y, H.i')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('confirmed_at')
                    ->label('Waktu Konfirmasi')
                    ->dateTime('d M Y, H.i')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                    ->options(WhatsappOrder::sourceFilterOptions()),
            ])
            ->recordActions([
                Action::make('jadiBeli')
                    ->label('Jadi Beli')
                    ->icon('heroicon-o-check-circle')
                    ->color('warning')
                    ->modalHeading('Catat Penjualan')
                    ->modalDescription(function (WhatsappOrder $record): string {
                        $productName = $record->product?->name_id ?? 'Produk';
                        $code = filled($record->product?->code) ? " ({$record->product->code})" : '';

                        return "{$productName}{$code} — Estimasi di website: {$record->formattedEstimatedTotal()} ({$record->quantity} unit).";
                    })
                    ->modalSubmitActionLabel('Simpan Penjualan')
                    ->visible(fn (WhatsappOrder $record): bool => $record->status === WhatsappOrder::STATUS_PENDING)
                    ->fillForm(fn (WhatsappOrder $record): array => [
                        'quantity' => $record->quantity,
                        'total_paid' => $record->estimated_total
                            ?? FormPenjualan::hargaNormal($record->product_id, $record->quantity),
                        'sold_at' => now()->toDateString(),
                        'sales_note' => $record->sales_note,
                        'kurangi_stok' => true,
                    ])
                    ->schema(FormPenjualan::isian())
                    ->action(function (array $data, WhatsappOrder $record): void {
                        $saved = DB::transaction(function () use ($data, $record): ?WhatsappOrder {
                            Product::query()->lockForUpdate()->find($record->product_id);
                            $order = WhatsappOrder::query()->lockForUpdate()->find($record->getKey());

                            if (! $order || $order->status !== WhatsappOrder::STATUS_PENDING) {
                                return null;
                            }

                            $order->update([
                                'quantity' => (int) $data['quantity'],
                                'total_paid' => (int) $data['total_paid'],
                                'sold_at' => $data['sold_at'],
                                'sales_note' => FormPenjualan::normalizeNote($data['sales_note'] ?? null),
                                'status' => WhatsappOrder::STATUS_CONFIRMED,
                                'confirmed_at' => now(),
                            ]);

                            $order->aturStok(! empty($data['kurangi_stok']) ? $order->quantity : 0);

                            return $order;
                        });

                        if ($saved) {
                            FormPenjualan::notifyStok($saved);
                        }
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
                Action::make('ubahPenjualan')
                    ->label('Ubah Penjualan')
                    ->icon('heroicon-o-pencil-square')
                    ->color('info')
                    ->modalHeading('Ubah Penjualan')
                    ->modalSubmitActionLabel('Simpan Penjualan')
                    ->visible(fn (WhatsappOrder $record): bool => $record->status === WhatsappOrder::STATUS_CONFIRMED)
                    ->fillForm(fn (WhatsappOrder $record): array => [
                        'quantity' => $record->quantity,
                        'total_paid' => $record->total_paid
                            ?? $record->estimated_total
                            ?? FormPenjualan::hargaNormal($record->product_id, $record->quantity),
                        'sold_at' => $record->sold_at?->toDateString()
                            ?? $record->confirmed_at?->toDateString()
                            ?? now()->toDateString(),
                        'sales_note' => $record->sales_note,
                        'kurangi_stok' => $record->stock_deducted > 0,
                    ])
                    ->schema(FormPenjualan::isian())
                    ->action(function (array $data, WhatsappOrder $record): void {
                        $saved = DB::transaction(function () use ($data, $record): ?WhatsappOrder {
                            Product::query()->lockForUpdate()->find($record->product_id);
                            $order = WhatsappOrder::query()->lockForUpdate()->find($record->getKey());

                            if (! $order || $order->status !== WhatsappOrder::STATUS_CONFIRMED) {
                                return null;
                            }

                            $order->update([
                                'quantity' => (int) $data['quantity'],
                                'total_paid' => (int) $data['total_paid'],
                                'sold_at' => $data['sold_at'],
                                'sales_note' => FormPenjualan::normalizeNote($data['sales_note'] ?? null),
                            ]);

                            // Stok hanya disesuaikan bila jumlah atau pilihannya berubah
                            $kurangi = (bool) ($data['kurangi_stok'] ?? false);
                            if ($order->wasChanged('quantity') || $kurangi !== ($order->stock_deducted > 0)) {
                                $order->aturStok($kurangi ? $order->quantity : 0);
                            }

                            return $order;
                        });

                        if ($saved) {
                            Notification::make()
                                ->success()
                                ->title('Data penjualan berhasil diperbarui')
                                ->body(FormPenjualan::keteranganStok($saved))
                                ->send();
                        }
                    }),
                Action::make('batalkanPenjualan')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan Penjualan?')
                    ->modalDescription('Status penjualan akan diubah menjadi Batal dan nilainya tidak lagi dihitung dalam total pendapatan.')
                    ->modalSubmitActionLabel('Ya, Batalkan')
                    ->visible(fn (WhatsappOrder $record): bool => $record->status === WhatsappOrder::STATUS_CONFIRMED)
                    ->action(function (WhatsappOrder $record): void {
                        $dikembalikan = DB::transaction(function () use ($record): ?int {
                            Product::query()->lockForUpdate()->find($record->product_id);
                            $order = WhatsappOrder::query()->lockForUpdate()->find($record->getKey());

                            if (! $order || $order->status !== WhatsappOrder::STATUS_CONFIRMED) {
                                return null;
                            }

                            $order->update([
                                'status' => WhatsappOrder::STATUS_CANCELLED,
                            ]);

                            return $order->aturStok(0);
                        });

                        if ($dikembalikan !== null) {
                            Notification::make()
                                ->info()
                                ->title('Penjualan dibatalkan')
                                ->body("Nilainya tidak lagi dihitung dalam total pendapatan. Stok dikembalikan {$dikembalikan} unit.")
                                ->send();
                        }
                    }),
                DeleteAction::make()
                    ->label('Hapus')
                    ->visible(fn (WhatsappOrder $record): bool => $record->status === WhatsappOrder::STATUS_CANCELLED),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deleteCancelledSelected')
                        ->authorize(fn (): bool => static::canDeleteAny())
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
