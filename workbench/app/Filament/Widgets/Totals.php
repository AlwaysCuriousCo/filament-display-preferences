<?php

namespace Workbench\App\Filament\Widgets;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Workbench\App\Models\User;

class Totals extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        return [
            Stat::make('People', User::query()->count()),
            Stat::make('Period', $this->pageFilters['period'] ?? 'All time'),
        ];
    }
}
