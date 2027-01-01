<?php

namespace App\Filament\Resources\VisitResource\Pages;

use App\Filament\Resources\VisitResource;
use App\Models\Visit;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListVisits extends ListRecords
{
    protected static string $resource = VisitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Ekspor CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function (): StreamedResponse {
                    $filename = 'riwayat-kunjungan-'.now()->format('Y-m-d').'.csv';

                    return response()->streamDownload(function (): void {
                        $handle = fopen('php://output', 'w');
                        fputcsv($handle, ['Waktu Mulai', 'Durasi (Detik)', 'Jumlah Halaman', 'Halaman Awal', 'Bahasa', 'Perangkat']);

                        Visit::query()
                            ->valid()
                            ->orderByDesc('started_at')
                            ->chunk(500, function ($visits) use ($handle): void {
                                foreach ($visits as $visit) {
                                    fputcsv($handle, [
                                        $visit->started_at?->toDateTimeString(),
                                        $visit->duration_seconds,
                                        $visit->page_count,
                                        $visit->landing_page,
                                        strtoupper($visit->locale),
                                        ucfirst($visit->device_type),
                                    ]);
                                }
                            });

                        fclose($handle);
                    }, $filename, [
                        'Content-Type' => 'text/csv; charset=UTF-8',
                    ]);
                }),
            Action::make('deleteAll')
                ->authorize(fn (): bool => VisitResource::canDeleteAny())
                ->label('Hapus Semua Riwayat')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Hapus Semua Riwayat Kunjungan?')
                ->modalDescription('Seluruh data riwayat kunjungan dan tampilan halaman akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.')
                ->modalSubmitActionLabel('Ya, Hapus Semua')
                ->action(function (): void {
                    Visit::query()->delete();

                    Notification::make()
                        ->success()
                        ->title('Semua riwayat kunjungan berhasil dihapus')
                        ->send();
                }),
        ];
    }
}
