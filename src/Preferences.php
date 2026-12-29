<?php

declare(strict_types=1);

namespace AlwaysCurious\FilamentDisplayPreferences;

use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The signed-in person's display preferences, read from the database once per request.
 *
 * With nobody signed in, everything has its default and nothing is saved.
 */
class Preferences
{
    public const string CUSTOMIZE_FROM_MENU = 'customize_from_menu';

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $loaded = [];

    /**
     * The key a dashboard's arrangement is kept under.
     */
    public static function dashboardKey(string $name): string
    {
        return "dashboard:{$name}";
    }

    /**
     * The key a widget's settings are kept under.
     */
    public static function widgetKey(string $name): string
    {
        return "widget:{$name}";
    }

    /**
     * A class name that can go in HTML, JavaScript and Livewire keys without escaping.
     *
     * @param  class-string  $class
     */
    public static function nameOf(string $class): string
    {
        return str_replace('\\', '.', $class);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function set(string $key, mixed $value): void
    {
        if (($owner = $this->owner()) === null) {
            return;
        }

        DisplayPreference::query()->updateOrCreate([...$owner, 'key' => $key], ['value' => $value]);

        unset($this->loaded[implode(':', $owner)]);
    }

    /**
     * @param  array<string>  $keys
     */
    public function forget(array $keys): void
    {
        if (($owner = $this->owner()) === null) {
            return;
        }

        $this->ownedBy($owner)->whereIn('key', $keys)->delete();

        unset($this->loaded[implode(':', $owner)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function all(): array
    {
        if (($owner = $this->owner()) === null) {
            return [];
        }

        return $this->loaded[implode(':', $owner)] ??= $this->ownedBy($owner)
            ->get(['key', 'value'])
            ->mapWithKeys(fn (DisplayPreference $preference): array => [(string) $preference->getAttribute('key') => $preference->getAttribute('value')])
            ->all();
    }

    /**
     * @param  array{user_type: string, user_id: string}  $owner
     * @return Builder<DisplayPreference>
     */
    private function ownedBy(array $owner): Builder
    {
        return DisplayPreference::query()->where($owner);
    }

    /**
     * @return array{user_type: string, user_id: string}|null
     */
    private function owner(): ?array
    {
        $user = Filament::auth()->user();

        return $user instanceof Authenticatable ? [
            'user_type' => $user instanceof Model ? $user->getMorphClass() : $user::class,
            'user_id' => (string) $user->getAuthIdentifier(),
        ] : null;
    }
}
