<?php

namespace App\Filament\Widgets;

use App\Models\Visit;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class VisitStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Ringkasan Kunjungan';

    protected ?string $description = 'Durasi merupakan perkiraan ketertarikan pengunjung (bukan bukti transaksi).';

    protected function getStats(): array
    {
        $base = Visit::query()->where('is_bot', false);

        $todayCount = (clone $base)
            ->whereDate('started_at', today())
            ->count();

        $lastSevenDaysQuery = (clone $base)
            ->where('started_at', '>=', now()->subDays(6)->startOfDay());

        $lastSevenDaysCount = (clone $lastSevenDaysQuery)->count();
        $avgSeconds = (int) round((float) ((clone $lastSevenDaysQuery)->avg('duration_seconds') ?? 0));

        $minutes = intdiv($avgSeconds, 60);
        $seconds = $avgSeconds % 60;
        $formattedAvg = $minutes > 0 ? "{$minutes}m {$seconds}d" : "{$seconds}d";

        return [
            Stat::make('Kunjungan Hari Ini', number_format($todayCount))
                ->description('Sesi kunjungan anonim hari ini')
                ->color('primary'),
            Stat::make('7 Hari Terakhir', number_format($lastSevenDaysCount))
                ->description('Total kunjungan 7 hari terakhir')
                ->color('success'),
            Stat::make('Rata-rata Durasi (7 Hari)', $formattedAvg)
                ->description('Perkiraan lama kunjungan aktif')
                ->color('warning'),
        ];
    }
}
