<?php

namespace App\Filament\Support;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use App\Models\WhatsappOrder;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class FormPenjualan
{
    public const MAX_QUANTITY = 100000;

    public const MAX_TOTAL_PAID = 999999999999;

    /**
     * Dipakai tombol Jadi Beli dan Ubah Penjualan.
     *
     * @return array<int, Field>
     */
    public static function isian(): array
    {
        return [
            TextInput::make('quantity')
                ->label('Jumlah (unit)')
                ->integer()
                ->minValue(1)
                ->maxValue(self::MAX_QUANTITY)
                ->required(),
            DatePicker::make('sold_at')
                ->label('Tanggal Penjualan')
                ->default(fn (): string => now()->toDateString())
                ->maxDate(fn (): string => now()->toDateString())
                ->required(),
            TextInput::make('total_paid')
                ->label('Total Dibayar')
                ->prefix('Rp')
                ->integer()
                ->minValue(0)
                ->maxValue(self::MAX_TOTAL_PAID)
                ->required()
                ->helperText('Isi harga deal untuk semua unit, tanpa ongkos kirim.'),
            TextInput::make('sales_note')
                ->label('Catatan (opsional)')
                ->maxLength(150),
            Toggle::make('kurangi_stok')
                ->label('Kurangi stok otomatis')
                ->default(true)
                ->helperText('Matikan bila barang dibuat baru atau pre-order.'),
        ];
    }

    /**
     * Dipakai tombol Tambah Penjualan.
     *
     * @return array<int, Field>
     */
    public static function isianManual(): array
    {
        $hitung = function (Get $get, Set $set): void {
            $set('total_paid', self::hargaNormal($get('product_id'), $get('quantity')));
        };

        [$jumlah, $tanggal, $total, $catatan, $kurangiStok] = self::isian();

        return [
            Select::make('product_id')
                ->label('Produk')
                ->options(fn (): array => Product::query()->orderBy('name_id')->pluck('name_id', 'id')->all())
                ->searchable()
                ->required()
                ->live()
                ->afterStateUpdated($hitung),
            Select::make('source')
                ->label('Sumber Penjualan')
                ->options(WhatsappOrder::manualSourceOptions())
                ->required(),
            $jumlah
                ->default(1)
                ->live(onBlur: true)
                ->afterStateUpdated($hitung),
            $tanggal,
            $total->helperText('Total terisi otomatis dari harga normal × jumlah dan bisa diganti. Isi harga deal tanpa ongkos kirim.'),
            $catatan,
            $kurangiStok,
        ];
    }

    public static function hargaNormal(mixed $produkId, mixed $jumlah): int
    {
        if (blank($produkId)) {
            return 0;
        }

        $price = max(0, (int) (Product::query()->whereKey($produkId)->value('price') ?? 0));
        $qty = min(self::MAX_QUANTITY, max(1, (int) $jumlah));

        return (int) min(self::MAX_TOTAL_PAID, $price * $qty);
    }

    public static function normalizeNote(mixed $note): ?string
    {
        $trimmed = trim((string) ($note ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }

    public static function notifyStok(WhatsappOrder $order): void
    {
        Notification::make()
            ->success()
            ->title('Penjualan tersimpan')
            ->body(self::keteranganStok($order))
            ->actions([
                Action::make('updateStock')
                    ->label('Lihat Stok')
                    ->button()
                    ->color('gray')
                    ->url(ProductResource::getUrl('index', ['update_stock' => $order->product_id])),
            ])
            ->send();
    }

    public static function keteranganStok(WhatsappOrder $order): string
    {
        $produk = Product::query()->find($order->product_id);
        $nama = $produk?->name_id ?? 'Produk';
        $sisa = $produk?->stock ?? 0;
        $deducted = (int) ($order->stock_deducted ?? 0);

        return match (true) {
            $deducted === 0 => "Stok {$nama} tidak dikurangi. Sisa stok {$sisa} unit.",
            $deducted < $order->quantity => "Stok {$nama} hanya berkurang {$deducted} dari {$order->quantity} unit karena stoknya habis.",
            default => "Stok {$nama} berkurang {$deducted} unit. Sisa stok {$sisa} unit.",
        };
    }
}
