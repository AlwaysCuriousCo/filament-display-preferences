<?php

declare(strict_types=1);

namespace AlwaysCurious\FilamentDisplayPreferences;

use AlwaysCurious\FilamentDisplayPreferences\Concerns\CustomizesDashboard;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class FilamentDisplayPreferencesServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(Preferences::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-display-preferences');

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'filament-display-preferences');

        // Served from public/ after `php artisan filament:assets`, so a panel needs no custom theme.
        FilamentAsset::register([
            Css::make('filament-display-preferences', __DIR__.'/../resources/css/display-preferences.css'),
        ], 'alwayscurious/filament-display-preferences');

        // The tab hangs from the top of the page, above whatever heading it has.
        FilamentView::registerRenderHook(PanelsRenderHook::PAGE_START, function (): string {
            $page = Livewire::current();

            return $page !== null && in_array(CustomizesDashboard::class, class_uses_recursive($page), true) && $page->hasCustomizeTab()
                ? view('filament-display-preferences::customize-tab', ['customizing' => $page->customizing])->render()
                : '';
        });

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/filament-display-preferences'),
        ], ['filament-display-preferences', 'filament-display-preferences-views']);

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/filament-display-preferences'),
        ], ['filament-display-preferences', 'filament-display-preferences-lang']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['filament-display-preferences', 'filament-display-preferences-migrations']);
    }
}
