<?php

declare(strict_types=1);

namespace AlwaysCurious\FilamentDisplayPreferences\Concerns;

use AlwaysCurious\FilamentDisplayPreferences\Preferences;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Arr;

/**
 * For a widget each person can set up for themselves, from the settings button edit mode puts in its header.
 */
trait HasSettings
{
    /**
     * @return array<string, mixed>
     */
    abstract public static function defaultSettings(): array;

    /**
     * The form for changing them, with a field for each default.
     *
     * @return array<Component>
     */
    abstract public static function settingsSchema(): array;

    /**
     * The signed-in person's settings, with the default for any they have not chosen.
     *
     * @return array<string, mixed>
     */
    public static function settings(): array
    {
        $defaults = static::defaultSettings();
        $saved = app(Preferences::class)->get(Preferences::widgetKey(Preferences::nameOf(static::class)), []);

        return [...$defaults, ...Arr::only($saved, array_keys($defaults))];
    }
}
