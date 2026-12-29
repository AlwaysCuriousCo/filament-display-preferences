# Filament Display Preferences

Let each user arrange, resize, hide and configure the widgets on their [Filament](https://filamentphp.com) dashboard.

- **Customize** is a small tab hanging from the top of the dashboard. It turns on edit mode, where every change saves at once.
- In edit mode, widgets are dragged by their header to reorder them, by their side edges to resize them, and onto the bar at the bottom to hide them.
- **Screen options**, in that bar, lists every widget with a checkbox to show or hide it. It also opens a list to reorder widgets from a touch screen or the keyboard, and resets the dashboard to its default.
- A widget can offer **settings** of its own, such as how many rows it shows.
- Each person's choices are their own. They only narrow what a dashboard shows: a widget's `canView()` still decides who may see it, and one a person may not see is never named to them.

It needs no custom theme.

## Requirements

- PHP 8.3 or later
- Laravel 12 or 13
- Filament 5

## Installation

The package is served from the Always Curious registry. Add it to your project once:

```bash
composer config repositories.alwayscurious composer https://packages.alwayscurious.cloud/r/composer
```

Install the package, then publish and run its migration, which creates the `display_preferences` table:

```bash
composer require alwayscurious/filament-display-preferences
php artisan vendor:publish --tag="filament-display-preferences-migrations"
php artisan migrate
php artisan filament:assets
```

Filament's installer adds `filament:upgrade` to your `composer.json`, which publishes the stylesheet again on each update. Without it, run `php artisan filament:assets` when you update.

## Usage

Add the trait to your dashboard page:

```php
namespace App\Filament\Pages;

use AlwaysCurious\FilamentDisplayPreferences\Concerns\CustomizesDashboard;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    use CustomizesDashboard;
}
```

If your panel was using Filament's own dashboard, register this one in its place in the panel provider's `pages()`.

The widgets, their default order and their default widths come from your dashboard and widgets as usual, including `getWidgets()`, `getColumns()`, `$sort`, `$columnSpan`, `Widget::make([...])` and page filters. The page is laid out on 12 columns from 1024 pixels wide, and in one column below that. A widget's `$columnStart` is not used, since people choose where widgets go. A panel can have several customizable dashboards, each arranged separately.

### Customize in the user menu

Register the plugin to let each person move Customize from the tab to their user menu, with a checkbox in Screen options:

```php
use AlwaysCurious\FilamentDisplayPreferences\DisplayPreferencesPlugin;

$panel->plugin(DisplayPreferencesPlugin::make());
```

### Widget names

While customizing, a widget goes by its class name: `LatestOrders` is "Latest Orders". One placed twice is numbered, as in "Latest Orders (2)". To match the headings people see, name them on the dashboard:

```php
protected function getWidgetLabels(): array
{
    return [LatestOrders::class => 'Orders this week'];
}
```

### Lists

`HasListSettings` lets each person choose how many rows a list shows, and whether the rest get a Show more button, pages, or are left out. Pass the table through `limitTable()`:

```php
use AlwaysCurious\FilamentDisplayPreferences\Concerns\HasListSettings;

class LatestOrders extends TableWidget
{
    use HasListSettings;

    public function table(Table $table): Table
    {
        return $this->limitTable($table
            ->query(fn () => Order::query()
                ->when(self::settings()['mine'], fn ($query) => $query->whereBelongsTo(auth()->user()))
                ->latest())
            ->columns([/* ... */]));
    }

    // Optional: settings besides those of every list.
    protected static function ownDefaultSettings(): array
    {
        return ['mine' => false];
    }

    protected static function ownSettingsSchema(): array
    {
        return [Toggle::make('mine')->label('Only my orders')];
    }
}
```

The table needs an Eloquent query. A widget that is not a table can paginate by `$this->rows()`, and call `showMore()` from its own button.

### Other settings

Any widget can have settings. Give each a default and a form field, and read them with `settings()`:

```php
use AlwaysCurious\FilamentDisplayPreferences\Concerns\HasSettings;

class Revenue extends StatsOverviewWidget
{
    use HasSettings;

    public static function defaultSettings(): array
    {
        return ['days' => 30];
    }

    public static function settingsSchema(): array
    {
        return [Select::make('days')->options([7 => '7 days', 30 => '30 days'])->required()];
    }

    protected function getStats(): array
    {
        $since = now()->subDays((int) self::settings()['days']);

        // ...
    }
}
```

A widget's settings follow it to every dashboard it is on.

### Renaming and moving classes

Choices are kept under the class names of the dashboard and its widgets. After one is renamed or moved, people see its defaults again unless you update the `key` and `value` columns of `display_preferences`.

## Customizing the package

```bash
php artisan vendor:publish --tag="filament-display-preferences-views"
php artisan vendor:publish --tag="filament-display-preferences-lang"
```

To restyle it, override its `fi-dp-*` classes in your panel's theme.

## Development

```bash
composer install
composer test
composer serve
```

`composer serve` opens a demo panel at `http://localhost:8000/admin`. Sign in as `test@example.com` with the password `password`.

## Changelog

See [CHANGELOG](CHANGELOG.md).

## Contributing

See the [contributing guide](.github/CONTRIBUTING.md).

## Security

See the [security policy](.github/SECURITY.md) for how to report a vulnerability.

## License

[MIT](LICENSE.md)
