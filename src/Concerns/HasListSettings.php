<?php

declare(strict_types=1);

namespace AlwaysCurious\FilamentDisplayPreferences\Concerns;

use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\WithoutUrlPagination;

/**
 * For a widget that lists things: each person sets how many it shows, and how to reach the rest.
 *
 * A table widget passes its table through limitTable(). Any other widget can paginate by rows() and call showMore().
 */
trait HasListSettings
{
    use HasSettings;

    // Every table on the dashboard would otherwise share one page number in the URL.
    use WithoutUrlPagination;

    /**
     * How many times the list has been extended with "Show more".
     */
    #[Locked]
    public int $extended = 0;

    /**
     * @return array<string, mixed>
     */
    public static function defaultSettings(): array
    {
        return ['rows' => 10, 'more' => 'button', ...static::ownDefaultSettings()];
    }

    /**
     * @return array<Component>
     */
    public static function settingsSchema(): array
    {
        $amounts = array_unique([5, 10, 15, 25, 50, (int) static::defaultSettings()['rows']]);
        sort($amounts);

        return [
            Select::make('rows')
                ->label(__('filament-display-preferences::messages.list.rows'))
                ->options(array_combine($amounts, array_map(strval(...), $amounts)))
                ->selectablePlaceholder(false)
                ->required(),
            Radio::make('more')
                ->label(__('filament-display-preferences::messages.list.more'))
                ->options([
                    'button' => __('filament-display-preferences::messages.list.more_button'),
                    'pages' => __('filament-display-preferences::messages.list.more_pages'),
                    'none' => __('filament-display-preferences::messages.list.more_none'),
                ])
                ->required(),
            ...static::ownSettingsSchema(),
        ];
    }

    public function showMore(): void
    {
        $this->extended++;
    }

    /**
     * Settings this widget has besides those of every list. Give 'rows' or 'more' here to change its default.
     *
     * @return array<string, mixed>
     */
    protected static function ownDefaultSettings(): array
    {
        return [];
    }

    /**
     * @return array<Component>
     */
    protected static function ownSettingsSchema(): array
    {
        return [];
    }

    /**
     * How many rows are on show, or on each page.
     */
    protected function rows(): int
    {
        return (int) static::settings()['rows'] * ($this->extended + 1);
    }

    /**
     * For tables with an Eloquent query.
     */
    protected function limitTable(Table $table): Table
    {
        if (static::settings()['more'] === 'pages') {
            return $table->paginated([$this->rows()]);
        }

        return $table
            ->paginated(false)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->limit($this->rows()))
            ->contentFooter(fn (): ?View => $this->hasMoreTableRecords() ? view('filament-display-preferences::show-more-row') : null);
    }

    private function hasMoreTableRecords(): bool
    {
        $records = $this->getTableRecords();

        return static::settings()['more'] === 'button'
            && $records instanceof Collection
            && $records->count() === $this->rows()
            && ($this->getFilteredTableQuery()?->toBase()->getCountForPagination() ?? 0) > $this->rows();
    }
}
