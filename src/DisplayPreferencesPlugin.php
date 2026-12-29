<?php

declare(strict_types=1);

namespace AlwaysCurious\FilamentDisplayPreferences;

use AlwaysCurious\FilamentDisplayPreferences\Concerns\CustomizesDashboard;
use Filament\Actions\Action;
use Filament\Contracts\Plugin;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Lets each person move Customize from the tab on the dashboard to their user menu.
 */
class DisplayPreferencesPlugin implements Plugin
{
    public const string ID = 'display-preferences';

    private bool $isInUserMenu = false;

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        //
    }

    /**
     * Adds an entry for each dashboard that can be customized. Done here because the panel's pages are not all known
     * while it is being registered, and only once, as a long-running server boots the same panel for every request.
     */
    public function boot(Panel $panel): void
    {
        if ($this->isInUserMenu) {
            return;
        }

        $this->isInUserMenu = true;

        $actions = [];

        foreach ($panel->getPages() as $page) {
            if (is_subclass_of($page, Page::class) && in_array(CustomizesDashboard::class, class_uses_recursive($page), true)) {
                $actions[] = $this->customizeAction($page);
            }
        }

        $panel->userMenuItems($actions);
    }

    /**
     * @param  class-string<Page>  $page
     */
    private function customizeAction(string $page): Action
    {
        return Action::make('customize-'.str_replace('\\', '-', $page))
            ->label(function () use ($page): string {
                $label = $page::getNavigationLabel();

                return __('filament-display-preferences::messages.customize_page', [
                    'page' => $label instanceof Htmlable ? strip_tags($label->toHtml()) : $label,
                ]);
            })
            ->icon(Heroicon::OutlinedSquares2x2)
            ->visible(fn (): bool => $page::canAccess() && app(Preferences::class)->get(Preferences::CUSTOMIZE_FROM_MENU, false))
            ->url(fn (): string => $page::getUrl(['customize' => 'true']));
    }
}
