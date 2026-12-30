<?php

namespace App\Filament\Resources\WhatsappOrderResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Filament\Resources\WhatsappOrderResource;
use App\Filament\Support\FormPenjualan;
use App\Models\WhatsappOrder;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListWhatsappOrders extends ListRecords
{
    protected static string $resource = WhatsappOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('tambahPenjualan')
                ->label('Tambah Penjualan')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->modalHeading('Tambah Penjualan')
                ->modalDescription('Untuk pembelian yang tidak melalui website.')
                ->modalSubmitActionLabel('Simpan Penjualan')
                ->schema(FormPenjualan::isianManual())
                ->action(function (array $data): void {
                    $productId = (int) $data['product_id'];
                    $quantity = (int) $data['quantity'];

                    $order = WhatsappOrder::query()->create([
                        'product_id' => $productId,
                        'quantity' => $quantity,
                        'estimated_total' => FormPenjualan::hargaNormal($productId, $quantity),
                        'total_paid' => (int) $data['total_paid'],
                        'sold_at' => $data['sold_at'],
                        'sales_note' => FormPenjualan::normalizeNote($data['sales_note'] ?? null),
                        'source' => $data['source'],
                        'locale' => 'id',
                        'status' => WhatsappOrder::STATUS_CONFIRMED,
                        'confirmed_at' => now(),
                    ]);

                    $updateStockUrl = ProductResource::getUrl('index', ['update_stock' => $order->product_id]);

                    Notification::make()
                        ->success()
                        ->title('Penjualan tersimpan. Jangan lupa perbarui stok.')
                        ->actions([
                            Action::make('updateStock')
                                ->label('Perbarui Stok')
                                ->button()
                                ->color('warning')
                                ->url($updateStockUrl),
                        ])
                        ->send();
                }),
            Action::make('deleteAllCancelled')
                ->label('Hapus Semua Batal')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->visible(fn (): bool => WhatsappOrder::query()->cancelled()->exists())
                ->requiresConfirmation()
                ->modalHeading('Hapus Semua Pesanan Batal?')
                ->modalDescription('Seluruh pesanan berstatus Batal akan dihapus permanen. Pesanan Menunggu dan Jadi Beli tetap aman.')
                ->modalSubmitActionLabel('Ya, Hapus Semua')
                ->action(function (): void {
                    $deleted = WhatsappOrder::query()->cancelled()->delete();

                    Notification::make()
                        ->success()
                        ->title("{$deleted} pesanan batal berhasil dihapus")
                        ->send();
                }),
        ];
    }
}
