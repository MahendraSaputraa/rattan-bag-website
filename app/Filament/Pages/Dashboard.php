<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\DailyVisitsChart;
use App\Filament\Widgets\DashboardAccountWidget;
use App\Filament\Widgets\MostPurchasedProductsWidget;
use App\Filament\Widgets\MostViewedProductsWidget;
use App\Filament\Widgets\PendapatanWidget;
use App\Filament\Widgets\VisitStatsOverview;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public const PERIOD_1_WEEK = '1_week';

    public const PERIOD_6_MONTHS = '6_months';

    public const PERIOD_1_YEAR = '1_year';

    public const PERIOD_3_YEARS = '3_years';

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make($this->getColumns())
                    ->key('top-widgets-grid')
                    ->schema(fn (): array => $this->getWidgetsSchemaComponents([
                        DashboardAccountWidget::class,
                        VisitStatsOverview::class,
                    ])),
                $this->getFiltersFormContentComponent(),
                Grid::make($this->getColumns())
                    ->key('bottom-widgets-grid')
                    ->schema(fn (): array => $this->getWidgetsSchemaComponents([
                        PendapatanWidget::class,
                        DailyVisitsChart::class,
                        MostViewedProductsWidget::class,
                        MostPurchasedProductsWidget::class,
                    ])),
            ]);
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Select::make('period')
                            ->label('Periode Dasbor')
                            ->options([
                                self::PERIOD_1_WEEK => '1 Minggu',
                                self::PERIOD_6_MONTHS => '6 Bulan',
                                self::PERIOD_1_YEAR => '1 Tahun',
                                self::PERIOD_3_YEARS => '3 Tahun',
                            ])
                            ->default(self::PERIOD_1_WEEK)
                            ->selectablePlaceholder(false),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @return array{key: string, label: string, start: Carbon, grouping: string}
     */
    public static function resolvePeriod(?string $period): array
    {
        return match ($period) {
            self::PERIOD_6_MONTHS => [
                'key' => self::PERIOD_6_MONTHS,
                'label' => '6 Bulan Terakhir',
                'start' => now()->subWeeks(25)->startOfWeek(),
                'grouping' => 'week',
            ],
            self::PERIOD_1_YEAR => [
                'key' => self::PERIOD_1_YEAR,
                'label' => '1 Tahun Terakhir',
                'start' => now()->subMonths(11)->startOfMonth(),
                'grouping' => 'month',
            ],
            self::PERIOD_3_YEARS => [
                'key' => self::PERIOD_3_YEARS,
                'label' => '3 Tahun Terakhir',
                'start' => now()->subMonths(35)->startOfMonth(),
                'grouping' => 'month',
            ],
            default => [
                'key' => self::PERIOD_1_WEEK,
                'label' => '1 Minggu Terakhir',
                'start' => now()->subDays(6)->startOfDay(),
                'grouping' => 'day',
            ],
        };
    }
}
