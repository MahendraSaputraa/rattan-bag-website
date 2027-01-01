<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Dashboard;
use App\Models\Product;
use App\Models\Visit;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class MostViewedProductsWidget extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $resolved = Dashboard::resolvePeriod($this->pageFilters['period'] ?? null);

        // Tayangan 0 detik tidak dihitung karena tidak menunjukkan minat
        $validPageViewConstraint = fn (Builder $query) => $query
            ->where('duration_seconds', '>', 0)
            ->where('viewed_at', '>=', $resolved['start'])
            ->whereHas('visit', fn (Builder $v) => $v->valid());

        return $table
            ->heading("Produk Paling Sering Dilihat ({$resolved['label']})")
            ->query(
                Product::query()
                    ->whereHas('pageViews', $validPageViewConstraint)
                    ->with('category')
                    ->withCount(['pageViews' => $validPageViewConstraint])
                    ->withAvg(['pageViews' => $validPageViewConstraint], 'duration_seconds')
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
