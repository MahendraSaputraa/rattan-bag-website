<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Dashboard;
use App\Models\WhatsappOrder;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class PendapatanWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected int|array|null $columns = [
        'default' => 1,
        'md' => 2,
    ];

    #[On('whatsapp-order-updated')]
    public function refreshStats(): void
    {
        $this->cachedStats = null;
    }

    protected function getHeading(): ?string
    {
        $resolved = Dashboard::resolvePeriod($this->pageFilters['period'] ?? null);

        return "Ringkasan Penjualan ({$resolved['label']})";
    }

    protected function getStats(): array
    {
        $resolved = Dashboard::resolvePeriod($this->pageFilters['period'] ?? null);

        $summary = WhatsappOrder::query()
            ->confirmedInPeriod($resolved['start'])
            ->selectRaw('COALESCE(SUM(total_paid), 0) as total_revenue, COUNT(*) as sales_count')
            ->first();

        $total = (int) ($summary->total_revenue ?? 0);
        $count = (int) ($summary->sales_count ?? 0);

        return [
            Stat::make('Total Pendapatan Penjualan', 'Rp '.number_format($total, 0, ',', '.'))
                ->description('Dari Total Dibayar, bukan laba')
                ->color('warning'),
            Stat::make('Penjualan Tercatat', number_format($count, 0, ',', '.'))
                ->description('Pesanan berstatus Jadi Beli')
                ->color('success'),
        ];
    }
}
