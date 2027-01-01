<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Dashboard;
use App\Models\Visit;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;

class DailyVisitsChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public function getHeading(): string|Htmlable|null
    {
        $resolved = Dashboard::resolvePeriod($this->pageFilters['period'] ?? null);

        return "Tren Kunjungan ({$resolved['label']})";
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
        ];
    }

    protected function getData(): array
    {
        $resolved = Dashboard::resolvePeriod($this->pageFilters['period'] ?? null);
        $start = $resolved['start'];
        $grouping = $resolved['grouping'];

        $visits = Visit::query()
            ->valid()
            ->where('started_at', '>=', $start)
            ->get(['started_at']);

        $labels = [];
        $counts = [];

        if ($grouping === 'day') {
            $grouped = $visits->groupBy(fn (Visit $visit): string => $visit->started_at->format('Y-m-d'));

            for ($i = 6; $i >= 0; $i--) {
                $date = Carbon::today()->subDays($i);
                $key = $date->format('Y-m-d');
                $labels[] = $date->translatedFormat('j M');
                $counts[] = isset($grouped[$key]) ? $grouped[$key]->count() : 0;
            }
        } elseif ($grouping === 'week') {
            $grouped = $visits->groupBy(fn (Visit $visit): string => $visit->started_at->copy()->startOfWeek()->format('Y-m-d'));

            for ($i = 25; $i >= 0; $i--) {
                $weekStart = Carbon::now()->subWeeks($i)->startOfWeek();
                $key = $weekStart->format('Y-m-d');
                $labels[] = $weekStart->translatedFormat('j M');
                $counts[] = isset($grouped[$key]) ? $grouped[$key]->count() : 0;
            }
        } else {
            $monthsBack = $resolved['key'] === Dashboard::PERIOD_3_YEARS ? 35 : 11;
            $grouped = $visits->groupBy(fn (Visit $visit): string => $visit->started_at->format('Y-m'));

            for ($i = $monthsBack; $i >= 0; $i--) {
                $month = Carbon::now()->subMonths($i)->startOfMonth();
                $key = $month->format('Y-m');
                $labels[] = $month->translatedFormat('M Y');
                $counts[] = isset($grouped[$key]) ? $grouped[$key]->count() : 0;
            }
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
