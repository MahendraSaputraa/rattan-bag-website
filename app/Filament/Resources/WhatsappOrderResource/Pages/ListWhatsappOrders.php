<?php

namespace App\Filament\Resources\WhatsappOrderResource\Pages;

use App\Filament\Resources\WhatsappOrderResource;
use App\Filament\Support\FormPenjualan;
use App\Models\WhatsappOrder;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListWhatsappOrders extends ListRecords
{
    protected static string $resource = WhatsappOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ekspor')
                ->label('Ekspor CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->modalHeading('Ekspor Penjualan')
                ->modalSubmitActionLabel('Unduh')
                ->schema([
                    DatePicker::make('dari')
                        ->label('Dari Tanggal')
                        ->default(fn (): string => now()->startOfMonth()->toDateString())
                        ->required(),
                    DatePicker::make('sampai')
                        ->label('Sampai Tanggal')
                        ->default(fn (): string => now()->toDateString())
                        ->afterOrEqual('dari')
                        ->required(),
                ])
                ->action(fn (array $data): StreamedResponse => $this->unduhPenjualan($data['dari'], $data['sampai'])),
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

                    $order = DB::transaction(function () use ($data, $productId, $quantity): WhatsappOrder {
                        $order = WhatsappOrder::query()->create([
                            'product_id' => $productId,
                            'quantity' => $quantity,
                            'stock_deducted' => 0,
                            'estimated_total' => FormPenjualan::hargaNormal($productId, $quantity),
                            'total_paid' => (int) $data['total_paid'],
                            'sold_at' => $data['sold_at'],
                            'sales_note' => FormPenjualan::normalizeNote($data['sales_note'] ?? null),
                            'source' => $data['source'],
                            'locale' => 'id',
                            'status' => WhatsappOrder::STATUS_CONFIRMED,
                            'confirmed_at' => now(),
                        ]);

                        $order->aturStok(! empty($data['kurangi_stok']) ? $quantity : 0);

                        return $order;
                    });

                    FormPenjualan::notifyStok($order);
                }),
            Action::make('deleteAllCancelled')
                ->label('Hapus Semua Batal')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->authorize(fn (): bool => WhatsappOrderResource::canDeleteAny())
                ->visible(fn (): bool => WhatsappOrder::query()->cancelled()->exists())
                ->requiresConfirmation()
                ->modalHeading('Hapus Semua Pesanan Batal?')
                ->modalDescription('Seluruh pesanan berstatus Batal akan dihapus permanen. Pesanan Menunggu dan Jadi Beli tetap aman.')
                ->modalSubmitActionLabel('Ya, Hapus Semua')
                ->action(function (): void {
                    // Satu per satu, agar setiap penghapusan tercatat di Riwayat Aktivitas
                    $deleted = WhatsappOrder::query()->cancelled()->get()->each->delete()->count();

                    Notification::make()
                        ->success()
                        ->title("{$deleted} pesanan batal berhasil dihapus")
                        ->send();
                }),
        ];
    }

    protected function unduhPenjualan(string $dari, string $sampai): StreamedResponse
    {
        $dari = Carbon::parse($dari)->toDateString();
        $sampai = Carbon::parse($sampai)->toDateString();
        $tanggal = fn (WhatsappOrder $o): string => ($o->sold_at ?? $o->confirmed_at ?? $o->created_at)->toDateString();

        $penjualan = WhatsappOrder::query()
            ->confirmedInPeriod(Carbon::parse($dari), Carbon::parse($sampai))
            ->with('product')
            ->get()
            ->sortBy($tanggal);

        return response()->streamDownload(function () use ($penjualan, $tanggal): void {
            // Mencegah catatan dibaca Excel sebagai rumus (termasuk spasi/baris baru di awal)
            $aman = fn (?string $t): string => preg_match('/^[\x00-\x20]*[=+\-@]|^[\t\r\n]/', (string) $t) ? "'{$t}" : (string) $t;
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            $tulis = fn (array $baris) => fputcsv($f, $baris, ';', '"', '');

            $tulis(['Tanggal', 'Kode', 'Produk', 'Jumlah', 'Estimasi', 'Total Dibayar', 'Sumber', 'Catatan']);

            foreach ($penjualan as $o) {
                $tulis([
                    $tanggal($o),
                    $aman($o->product?->code),
                    $aman($o->product?->name_id),
                    $o->quantity,
                    $o->estimated_total,
                    $o->total_paid,
                    WhatsappOrder::sourceLabel($o->source),
                    $aman($o->sales_note),
                ]);
            }

            $tulis(['TOTAL', '', '', $penjualan->sum('quantity'), '', $penjualan->sum('total_paid'), '', '']);
            fclose($f);
        }, "penjualan-{$dari}-sampai-{$sampai}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
