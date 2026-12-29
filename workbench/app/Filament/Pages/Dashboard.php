<?php

namespace Workbench\App\Filament\Pages;

use AlwaysCurious\FilamentDisplayPreferences\Concerns\CustomizesDashboard;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\Widget;
use Workbench\App\Filament\Widgets\People;

class Dashboard extends BaseDashboard
{
    use CustomizesDashboard;

    /**
     * @return array<class-string<Widget>, string>
     */
    protected function getWidgetLabels(): array
    {
        return [People::class => 'Everyone here'];
    }
}
