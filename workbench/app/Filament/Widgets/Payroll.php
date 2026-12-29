<?php

namespace Workbench\App\Filament\Widgets;

use AlwaysCurious\FilamentDisplayPreferences\Concerns\HasSettings;
use Filament\Forms\Components\Toggle;

/**
 * Only for the boss.
 */
class Payroll extends Note
{
    use HasSettings;

    protected static ?int $sort = 3;

    public string $text = 'What everyone is paid.';

    public static function canView(): bool
    {
        return auth()->user()?->email === 'test@example.com';
    }

    public static function defaultSettings(): array
    {
        return ['cents' => false];
    }

    public static function settingsSchema(): array
    {
        return [Toggle::make('cents')->label('Show cents')];
    }
}
