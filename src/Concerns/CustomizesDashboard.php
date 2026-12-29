<?php

declare(strict_types=1);

namespace AlwaysCurious\FilamentDisplayPreferences\Concerns;

use AlwaysCurious\FilamentDisplayPreferences\DisplayPreferencesPlugin;
use AlwaysCurious\FilamentDisplayPreferences\Preferences;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\Size;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * For a Filament dashboard page. Each person can put its widgets in their own order, set their widths, hide the ones
 * they do not want and change the settings a widget offers. That only ever narrows what they see: getWidgets() still
 * says what the dashboard has, and each widget's own canView() whether they may see it at all.
 *
 * Customize, a tab at the top of the page or an entry in the user menu as each person prefers, turns on edit mode,
 * where every change saves at once. Its floating bar opens Screen options, which shows and hides widgets, and from
 * there a list that reorders them for touch screens and the keyboard.
 */
trait CustomizesDashboard
{
    /**
     * The page is this many columns wide, and a widget at least WIDGET_MIN_SPAN of them.
     */
    public const int WIDGET_GRID_COLUMNS = 12;

    public const int WIDGET_MIN_SPAN = 3;

    /**
     * Kept in the URL so the user menu can open the dashboard in edit mode.
     */
    #[Url(as: 'customize')]
    public bool $customizing = false;

    #[Unexposed]
    public function getWidgetsContentComponent(): Component
    {
        return View::make('filament-display-preferences::dashboard')->viewData(fn (): array => [
            'cells' => $this->widgetCells(),
        ]);
    }

    /**
     * Puts the widgets on the page in the order they were dragged into.
     *
     * @param  array<string>  $names
     */
    public function reorderWidgets(array $names): void
    {
        $shown = $this->offeredWidgets()->where('shown', true)->keys();

        $this->arrangeWidgets($shown->intersect($names)
            ->sortBy(fn (string $name): int => (int) array_search($name, $names, true))
            ->map(fn (string $name): array => ['widget' => $name, 'shown' => true])
            ->all());
    }

    public function hideWidget(string $name): void
    {
        $this->changeWidget($name, ['shown' => false]);
    }

    /**
     * Shows a hidden widget again, at the top of the page.
     */
    public function showWidget(string $name): void
    {
        $this->changeWidget($name, ['shown' => true], toTop: true);
    }

    public function resizeWidget(string $name, int $span): void
    {
        $this->changeWidget($name, ['span' => self::clampSpan($span)]);
    }

    /**
     * Moves Customize between the tab at the top of the dashboard and the user menu.
     */
    public function customizeFromMenu(bool $fromMenu): void
    {
        $this->preferences()->set(Preferences::CUSTOMIZE_FROM_MENU, $fromMenu);

        // The user menu is in one or the other.
        $this->dispatch('refresh-topbar');
        $this->dispatch('refresh-sidebar');
    }

    /**
     * Whether to show the Customize tab: to anyone signed in who does not have it in their user menu.
     */
    #[Unexposed]
    public function hasCustomizeTab(): bool
    {
        return Filament::auth()->check()
            && ! ($this->canCustomizeFromMenu() && $this->preferences()->get(Preferences::CUSTOMIZE_FROM_MENU, false));
    }

    #[Unexposed]
    public function canCustomizeFromMenu(): bool
    {
        return Filament::hasPlugin(DisplayPreferencesPlugin::ID) && Filament::hasUserMenu();
    }

    #[Unexposed]
    public function arrangeWidgetsAction(): Action
    {
        return Action::make('arrangeWidgets')
            ->label(__('filament-display-preferences::messages.reorder.label'))
            ->link()
            ->modalHeading(__('filament-display-preferences::messages.reorder.heading'))
            ->modalDescription(__('filament-display-preferences::messages.reorder.description'))
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitActionLabel(__('filament-display-preferences::messages.save'))
            ->fillForm(fn (): array => ['widgets' => $this->offeredWidgets()
                ->map(fn (array $choice, string $name): array => ['widget' => $name, 'label' => $this->widgetLabel($name), 'shown' => $choice['shown']])
                ->values()
                ->all()])
            ->schema([
                Repeater::make('widgets')
                    ->hiddenLabel()
                    ->addable(false)
                    ->deletable(false)
                    // Rows are dragged; the move buttons are for the keyboard and only show once tabbed to.
                    ->reorderableWithButtons()
                    ->moveUpAction(fn (Action $action): Action => $action->extraAttributes(['class' => 'fi-dp-keyboard-only']))
                    ->moveDownAction(fn (Action $action): Action => $action->extraAttributes(['class' => 'fi-dp-keyboard-only']))
                    ->reorderAction(fn (Action $action): Action => $action->icon(Heroicon::Bars3))
                    ->extraAttributes(['class' => 'fi-dp-reorder'])
                    ->table([
                        TableColumn::make(__('filament-display-preferences::messages.reorder.widget')),
                        TableColumn::make(__('filament-display-preferences::messages.reorder.show'))->width('4rem'),
                    ])
                    ->schema([
                        Hidden::make('widget'),
                        Hidden::make('label'),
                        TextEntry::make('name')
                            ->hiddenLabel()
                            ->state(fn (Get $get): ?string => $get('label'))
                            // With a mouse the name drags the row as well; on a touch screen it is left for scrolling.
                            ->extraEntryWrapperAttributes([
                                'x-data' => '{}',
                                'x-bind:x-sortable-handle' => "window.matchMedia('(pointer: fine)').matches",
                                'class' => 'fi-dp-reorder-name',
                            ]),
                        Toggle::make('shown')
                            ->label(fn (Get $get): string => __('filament-display-preferences::messages.show_widget', ['widget' => $get('label')])),
                    ]),
            ])
            ->action(fn (array $data) => $this->arrangeWidgets($data['widgets']));
    }

    /**
     * The settings of the widget named in the action's arguments.
     */
    #[Unexposed]
    public function widgetSettingsAction(): Action
    {
        return Action::make('widgetSettings')
            ->label(fn (array $arguments): string => __('filament-display-preferences::messages.settings.label', ['widget' => $this->widgetLabel($this->configurableWidget($arguments))]))
            ->iconButton()
            ->icon(Heroicon::OutlinedCog6Tooth)
            ->color('gray')
            ->size(Size::Small)
            ->tooltip(__('filament-display-preferences::messages.settings.tooltip'))
            ->modalHeading(fn (array $arguments): string => $this->widgetLabel($this->configurableWidget($arguments)))
            ->modalDescription(__('filament-display-preferences::messages.settings.description'))
            ->modalWidth(Width::Medium)
            ->modalSubmitActionLabel(__('filament-display-preferences::messages.save'))
            ->fillForm(fn (array $arguments): array => $this->widgetSettings($this->configurableWidget($arguments)) ?? [])
            ->schema(fn (array $arguments): array => $this->widgetClass($this->configurableWidget($arguments))::settingsSchema())
            ->action(fn (array $data, array $arguments) => $this->preferences()->set(
                self::settingsKey($this->widgetClass($this->configurableWidget($arguments))),
                $data,
            ));
    }

    #[Unexposed]
    public function resetWidgetsAction(): Action
    {
        return Action::make('resetWidgets')
            ->label(__('filament-display-preferences::messages.reset.label'))
            ->link()
            ->color('gray')
            ->visible(fn (): bool => $this->customizedKeys() !== [])
            ->requiresConfirmation()
            ->modalDescription(__('filament-display-preferences::messages.reset.description'))
            ->action(fn () => $this->preferences()->forget($this->customizedKeys()));
    }

    /**
     * What widgets are called while customizing, if not after their class. Best matched to their headings.
     *
     * @return array<class-string<Widget>, string>
     */
    protected function getWidgetLabels(): array
    {
        return [];
    }

    private function preferences(): Preferences
    {
        return app(Preferences::class);
    }

    private static function arrangementKey(): string
    {
        return Preferences::dashboardKey(Preferences::nameOf(static::class));
    }

    /**
     * @param  class-string<Widget>  $widget
     */
    private static function settingsKey(string $widget): string
    {
        return Preferences::widgetKey(Preferences::nameOf($widget));
    }

    /**
     * The saved preferences that Reset to default clears.
     *
     * @return array<string>
     */
    private function customizedKeys(): array
    {
        return $this->dashboardWidgets()
            ->map(fn (string|WidgetConfiguration $widget): string => self::settingsKey($this->normalizeWidgetClass($widget)))
            ->push(self::arrangementKey())
            ->unique()
            ->filter(fn (string $key): bool => $this->preferences()->has($key))
            ->values()
            ->all();
    }

    /**
     * Every widget the dashboard has, by the name used for it in saved arrangements and in the page. One that is on
     * the dashboard more than once is numbered.
     *
     * @return Collection<string, class-string<Widget>|WidgetConfiguration>
     */
    private function dashboardWidgets(): Collection
    {
        $seen = [];

        return collect($this->getWidgets())->mapWithKeys(function (string|WidgetConfiguration $widget) use (&$seen): array {
            $name = Preferences::nameOf($this->normalizeWidgetClass($widget));
            $count = $seen[$name] = ($seen[$name] ?? 0) + 1;

            return [$count === 1 ? $name : "{$name}-{$count}" => $widget];
        });
    }

    /**
     * @return class-string<Widget>
     */
    private function widgetClass(string $name): string
    {
        return $this->normalizeWidgetClass($this->dashboardWidgets()[$name]);
    }

    /**
     * Every dashboard widget in this person's order, whether they want it shown, and its width in columns if they
     * chose one. A widget added since they last saved comes last, shown.
     *
     * @return Collection<string, array{shown: bool, span?: int}>
     */
    private function widgetArrangement(): Collection
    {
        $widgets = $this->dashboardWidgets();

        /** @var array<array{widget: string, shown: bool, span?: int}> $saved */
        $saved = $this->preferences()->get(self::arrangementKey(), []);

        $arrangement = [];

        foreach ($saved as $row) {
            if ($widgets->has($row['widget'])) {
                $arrangement[$row['widget']] = ['shown' => $row['shown'], ...(isset($row['span']) ? ['span' => $row['span']] : [])];
            }
        }

        foreach ($widgets->keys() as $name) {
            $arrangement[$name] ??= ['shown' => true];
        }

        return collect($arrangement);
    }

    /**
     * The part of the arrangement this person may see right now, so nothing withheld from them is named.
     *
     * @return Collection<string, array{shown: bool, span?: int}>
     */
    private function offeredWidgets(): Collection
    {
        return $this->widgetArrangement()->filter(fn (array $choice, string $name): bool => $this->widgetClass($name)::canView());
    }

    /**
     * Saves the order and choices given for some of the widgets on offer. The rest, which this person may not see
     * right now, keep their place and their choice.
     *
     * @param  array<array{widget: string, shown: bool}>  $rows
     */
    private function arrangeWidgets(array $rows): void
    {
        $arrangement = $this->widgetArrangement();
        $chosen = collect($rows)->pluck('shown', 'widget')
            ->intersectByKeys($this->offeredWidgets())
            ->map(fn (mixed $shown, string $name): array => [...$arrangement[$name], 'shown' => (bool) $shown]);
        $order = $chosen->keys()->all();
        $arranged = [];

        foreach ($arrangement as $name => $choice) {
            if ($chosen->has($name)) {
                $name = (string) array_shift($order);
                $choice = $chosen[$name];
            }

            $arranged[$name] = $choice;
        }

        $this->storeArrangement(collect($arranged));
    }

    /**
     * Changes one widget, ignoring any this person is not offered.
     *
     * @param  array{shown?: bool, span?: int}  $changes
     */
    private function changeWidget(string $name, array $changes, bool $toTop = false): void
    {
        if (! $this->offeredWidgets()->has($name)) {
            return;
        }

        $arrangement = $this->widgetArrangement();
        $changed = [...$arrangement[$name], ...$changes];

        $this->storeArrangement($toTop
            ? $arrangement->forget($name)->prepend($changed, $name)
            : $arrangement->put($name, $changed));
    }

    /**
     * @param  Collection<string, array{shown: bool, span?: int}>  $arrangement
     */
    private function storeArrangement(Collection $arrangement): void
    {
        $this->preferences()->set(self::arrangementKey(), $arrangement
            ->map(fn (array $choice, string $name): array => ['widget' => $name, ...$choice])
            ->values()
            ->all());
    }

    /**
     * The widgets on offer, as the page draws them.
     *
     * @return array<array{widget: class-string<Widget>, properties: array<string, mixed>, name: string, label: string, shown: bool, span: int, settings: array<string, mixed>|null}>
     */
    private function widgetCells(): array
    {
        $widgets = $this->dashboardWidgets();

        return $this->offeredWidgets()
            ->map(fn (array $choice, string $name): array => [
                'widget' => $this->widgetClass($name),
                'properties' => $this->widgetProperties($widgets[$name]),
                'name' => $name,
                'label' => $this->widgetLabel($name),
                'shown' => $choice['shown'],
                'span' => $choice['span'] ?? $this->defaultSpan($this->widgetClass($name)),
                'settings' => $this->widgetSettings($name),
            ])
            ->values()
            ->all();
    }

    /**
     * What Filament's own dashboard passes to a widget.
     *
     * @param  class-string<Widget>|WidgetConfiguration  $widget
     * @return array<string, mixed>
     */
    private function widgetProperties(string|WidgetConfiguration $widget): array
    {
        return [
            ...$this->getWidgetData(),
            ...$this->normalizeWidgetClass($widget)::getDefaultProperties(),
            ...($widget instanceof WidgetConfiguration ? $widget->getProperties() : []),
            ...(property_exists($this, 'filters') ? ['pageFilters' => $this->filters] : []),
        ];
    }

    /**
     * The name of the widget in an action's arguments, which must be on offer and have settings.
     *
     * @param  array{widget?: string}  $arguments
     */
    private function configurableWidget(array $arguments): string
    {
        $name = $arguments['widget'] ?? '';

        abort_unless($this->offeredWidgets()->has($name) && $this->widgetSettings($name) !== null, 404);

        return $name;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function widgetSettings(string $name): ?array
    {
        $widget = $this->widgetClass($name);

        return in_array(HasSettings::class, class_uses_recursive($widget), true) ? $widget::settings() : null;
    }

    private function widgetLabel(string $name): string
    {
        $widget = $this->widgetClass($name);
        $number = Str::after($name, Preferences::nameOf($widget).'-');

        return ($this->getWidgetLabels()[$widget] ?? Str::headline(class_basename($widget))).($number === $name ? '' : " ({$number})");
    }

    /**
     * The width a widget asks for on the page's own columns, scaled to the grid used here.
     *
     * @param  class-string<Widget>  $widget
     */
    private function defaultSpan(string $widget): int
    {
        $span = self::atDesktop(app($widget)->getColumnSpan());
        $columns = max(1, (int) (self::atDesktop($this->getColumns()) ?? 1));

        return $span === 'full'
            ? self::WIDGET_GRID_COLUMNS
            : self::clampSpan((int) round(self::WIDGET_GRID_COLUMNS * (int) ($span ?? 1) / $columns));
    }

    /**
     * The value in force on a desktop screen of one given for each breakpoint. Where a value does not say the
     * breakpoint, as in getColumns() returning 2, it is already that.
     *
     * @param  int|string|array<string, int|string|null>  $value
     */
    private static function atDesktop(int|string|array $value): int|string|null
    {
        return is_array($value)
            ? $value['xl'] ?? $value['lg'] ?? $value['md'] ?? $value['sm'] ?? $value['default'] ?? null
            : $value;
    }

    private static function clampSpan(int $span): int
    {
        return max(self::WIDGET_MIN_SPAN, min(self::WIDGET_GRID_COLUMNS, $span));
    }
}
