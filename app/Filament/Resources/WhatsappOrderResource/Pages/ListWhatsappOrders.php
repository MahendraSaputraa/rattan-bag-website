<?php

namespace App\Filament\Resources\WhatsappOrderResource\Pages;

use App\Filament\Resources\WhatsappOrderResource;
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
            Action::make('deleteAllCancelled')
                ->label('Hapus Semua Batal')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->visible(fn (): bool => WhatsappOrder::query()->cancelled()->exists())
                ->requiresConfirmation()
                ->modalHeading('Hapus Semua Pesanan Batal?')
                ->modalDescription('Seluruh pesanan WhatsApp berstatus Batal akan dihapus permanen. Pesanan Menunggu dan Jadi Beli tetap aman.')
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
