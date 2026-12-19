<?php

namespace App\Filament\Widgets;

use Filament\Widgets\AccountWidget;

class DashboardAccountWidget extends AccountWidget
{
    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';
}
