<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Dashboard;
use App\Models\Product;
use App\Models\WhatsappOrder;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class MostPurchasedProductsWidget extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    #[On('whatsapp-order-updated')]
    public function refreshTable(): void {}

    public function table(Table $table): Table
    {
        $resolved = Dashboard::resolvePeriod($this->pageFilters['period'] ?? null);
        $start = $resolved['start'];

        $orderConstraint = function (Builder $query) use ($start): void {
            $query->where('status', WhatsappOrder::STATUS_CONFIRMED)
                ->where(function (Builder $dateQuery) use ($start): void {
                    $dateQuery->where('confirmed_at', '>=', $start)
                        ->orWhere(function (Builder $fallback) use ($start): void {
                            $fallback->whereNull('confirmed_at')
                                ->where('created_at', '>=', $start);
                        });
                });
        };

        return $table
            ->heading("Produk Paling Banyak Dibeli ({$resolved['label']})")
            ->query(
                Product::query()
                    ->whereHas('whatsappOrders', $orderConstraint)
                    ->with('category')
                    ->withSum(['whatsappOrders as purchased_units_sum' => $orderConstraint], 'quantity')
                    ->withCount(['whatsappOrders as confirmed_orders_count' => $orderConstraint])
                    ->orderByDesc('purchased_units_sum')
                    ->orderByDesc('confirmed_orders_count')
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('name_id')
                    ->label('Nama Produk'),
                TextColumn::make('code')
                    ->label('Kode Barang')
                    ->placeholder('-'),
                TextColumn::make('category.name_id')
                    ->label('Kategori'),
                TextColumn::make('purchased_units_sum')
                    ->label('Jumlah Unit Dibeli')
                    ->numeric()
                    ->suffix(' unit'),
                TextColumn::make('confirmed_orders_count')
                    ->label('Jumlah Pesanan')
                    ->numeric(),
            ])
            ->paginated(false);
    }
}
