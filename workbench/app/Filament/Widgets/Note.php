<?php

namespace Workbench\App\Filament\Widgets;

use Filament\Widgets\Widget;

class Note extends Widget
{
    protected string $view = 'workbench::note';

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    public string $text = 'A note for everyone.';
}
