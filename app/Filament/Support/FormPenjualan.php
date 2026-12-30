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
                ->maxLength(150)
                ->helperText('Jangan isi nama atau nomor telepon pembeli.'),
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

        [$jumlah, $tanggal, $total, $catatan] = self::isian();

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

    public static function notifyUpdateStock(WhatsappOrder $order): void
    {
        $productName = $order->product?->name_id ?? 'Produk';
        $updateStockUrl = ProductResource::getUrl('index', ['update_stock' => $order->product_id]);

        Notification::make()
            ->warning()
            ->title('Pengingat Perbarui Stok')
            ->body("Kurangi stok {$productName} sebanyak {$order->quantity} unit")
            ->persistent()
            ->actions([
                Action::make('updateStock')
                    ->label('Perbarui Stok')
                    ->button()
                    ->color('warning')
                    ->url($updateStockUrl),
            ])
            ->send();
    }
}
