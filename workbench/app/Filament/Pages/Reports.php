<?php

namespace Workbench\App\Filament\Pages;

use AlwaysCurious\FilamentDisplayPreferences\Concerns\CustomizesDashboard;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFilters;
use Workbench\App\Filament\Widgets\Note;
use Workbench\App\Filament\Widgets\Totals;

/**
 * A second dashboard, with page filters, three columns and one widget placed twice.
 */
class Reports extends BaseDashboard
{
    use CustomizesDashboard;
    use HasFilters;

    protected static string $routePath = '/reports';

    protected static ?string $title = 'Reports';

    public function getWidgets(): array
    {
        return [Note::make(['text' => 'First note']), Note::make(['text' => 'Second note']), Totals::class];
    }

    public function getColumns(): array
    {
        return ['md' => 2, 'xl' => 3];
    }
}
