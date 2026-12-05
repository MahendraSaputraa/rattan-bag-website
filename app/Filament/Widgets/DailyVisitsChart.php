<?php

namespace App\Filament\Widgets;

use App\Models\Visit;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class DailyVisitsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'Tren Kunjungan 14 Hari Terakhir';

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $start = now()->subDays(13)->startOfDay();

        $visits = Visit::query()
            ->where('is_bot', false)
            ->where('started_at', '>=', $start)
            ->get(['started_at'])
            ->groupBy(fn (Visit $visit): string => $visit->started_at->format('Y-m-d'));

        $labels = [];
        $counts = [];

        for ($i = 13; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $key = $date->format('Y-m-d');
            $labels[] = $date->format('d M');
            $counts[] = isset($visits[$key]) ? $visits[$key]->count() : 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Kunjungan',
                    'data' => $counts,
                    'borderColor' => '#8B5E3C',
                    'backgroundColor' => 'rgba(139, 94, 60, 0.12)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
