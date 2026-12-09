<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use App\Models\Visit;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class MostViewedProductsWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Produk Paling Sering Dilihat')
            ->query(
                Product::query()
                    ->whereHas('pageViews')
                    ->with('category')
                    ->withCount('pageViews')
                    ->withAvg('pageViews', 'duration_seconds')
                    ->orderByDesc('page_views_count')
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
                TextColumn::make('page_views_count')
                    ->label('Jumlah Dilihat')
                    ->numeric(),
                TextColumn::make('page_views_avg_duration_seconds')
                    ->label('Rata-rata Lama Dilihat')
                    ->formatStateUsing(fn ($state): string => Visit::formatDuration((int) round((float) ($state ?? 0)))),
            ])
            ->paginated(false);
    }
}
