<?php

declare(strict_types=1);

use AlwaysCurious\FilamentDisplayPreferences\Concerns\HasListSettings;
use AlwaysCurious\FilamentDisplayPreferences\DisplayPreference;
use AlwaysCurious\FilamentDisplayPreferences\Preferences;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Workbench\App\Filament\Pages\Dashboard;
use Workbench\App\Filament\Pages\Reports;
use Workbench\App\Filament\Widgets\Note;
use Workbench\App\Filament\Widgets\Payroll;
use Workbench\App\Filament\Widgets\People;
use Workbench\App\Filament\Widgets\Totals;
use Workbench\App\Models\User;
use Workbench\Database\Factories\UserFactory;

/** The name the page uses for a widget. */
function named(string $widget): string
{
    return Preferences::nameOf($widget);
}

/** The one person who may see Payroll. */
function boss(): User
{
    return UserFactory::new()->create(['email' => 'test@example.com']);
}

/**
 * The width of each widget the dashboard draws, in order.
 *
 * @return array<string, int>
 */
function cells(string $page = Dashboard::class): array
{
    preg_match_all('/data-widget="([^"]+)"\s+data-span="(\d+)"/', Livewire::test($page)->html(), $found);

    return array_combine($found[1], array_map(intval(...), $found[2]));
}

/**
 * The rows the reorder list opens with.
 *
 * @return list<array{widget: string, label: string, shown: bool}>
 */
function listed(): array
{
    return array_values(Livewire::test(Dashboard::class)->mountAction('arrangeWidgets')->get('mountedActions.0.data.widgets'));
}

function saveList(array $rows): void
{
    Livewire::test(Dashboard::class)->callAction('arrangeWidgets', ['widgets' => $rows])->assertHasNoFormErrors();
}

function settingsOf(string $widget): TestAction
{
    return TestAction::make('widgetSettings')->arguments(['widget' => named($widget)]);
}

it('draws the dashboard as Filament would for someone who has changed nothing', function () {
    $this->actingAs(boss());

    expect(cells())->toBe([named(Totals::class) => 12, named(People::class) => 6, named(Note::class) => 6, named(Payroll::class) => 6])
        ->and(cells(Reports::class))->toBe([named(Note::class) => 4, named(Note::class).'-2' => 4, named(Totals::class) => 12]);

    Livewire::test(Dashboard::class)->assertActionHidden('resetWidgets')->set('customizing', true)->assertDontSee('Reset to default');
    $this->get(Dashboard::getUrl())->assertOk()->assertSee('A note for everyone.');
});

it('keeps each person\'s own order and hidden widgets, and resets to the default', function () {
    $this->actingAs($kim = boss());
    $default = cells();
    $rows = array_map(fn (array $row): array => [...$row, 'shown' => $row['widget'] !== named(People::class)], array_reverse(listed()));

    saveList($rows);

    expect(array_keys(cells()))->toBe([named(Payroll::class), named(Note::class), named(Totals::class)])
        ->and(array_column(listed(), 'widget'))->toBe(array_column($rows, 'widget'));

    $this->actingAs(UserFactory::new()->create());
    expect(array_keys(cells()))->toBe([named(Totals::class), named(People::class), named(Note::class)]);

    $this->actingAs($kim);
    Livewire::test(Dashboard::class)->callAction('resetWidgets')->assertActionHidden('resetWidgets');

    expect(cells())->toBe($default)->and(DisplayPreference::query()->count())->toBe(0);
});

it('saves each change made on the page', function () {
    $this->actingAs(boss());
    $people = named(People::class);
    $dashboard = Livewire::test(Dashboard::class)->assertDontSee('Hide Everyone here')->set('customizing', true)->assertSee('Hide Everyone here');

    $dragged = [named(Note::class), $people, named(Payroll::class), named(Totals::class)];
    $dashboard->call('reorderWidgets', $dragged);
    expect(array_keys(cells()))->toBe($dragged);

    foreach ([4 => 4, 99 => 12, 0 => 3] as $asked => $kept) {
        $dashboard->call('resizeWidget', $people, $asked);
        expect(cells()[$people])->toBe($kept);
    }

    // Hidden, then moved around and saved from the list, it keeps its width and comes back at the top.
    $dashboard->call('hideWidget', $people);
    expect(cells())->not->toHaveKey($people);
    $dashboard->call('reorderWidgets', array_reverse(array_keys(cells())));
    saveList(listed());
    expect(cells())->not->toHaveKey($people);
    $dashboard->call('showWidget', $people);
    expect(array_key_first(cells()))->toBe($people)->and(cells()[$people])->toBe(3);
});

it('never names or changes a widget the person may not see', function () {
    $this->actingAs(UserFactory::new()->create());
    $payroll = named(Payroll::class);

    expect(array_column(listed(), 'widget'))->not->toContain($payroll);

    Livewire::test(Dashboard::class)->set('customizing', true)
        ->assertDontSee('Payroll')
        ->call('hideWidget', $payroll)
        ->call('resizeWidget', $payroll, 4)
        ->call('showWidget', 'NoSuchWidget');
    expect(DisplayPreference::query()->count())->toBe(0);

    saveList([['widget' => $payroll, 'label' => 'Payroll', 'shown' => false], ...listed()]);
    Livewire::test(Dashboard::class)->call('reorderWidgets', [$payroll, 'NoSuchWidget', named(Note::class)]);

    expect(cells())->not->toHaveKey($payroll);
    $saved = collect(DisplayPreference::query()->sole()->value)->pluck('shown', 'widget');
    expect($saved[$payroll])->toBeTrue()->and($saved)->not->toHaveKey('NoSuchWidget');
});

it('leaves a widget the person cannot see for now as they arranged it', function () {
    $this->actingAs($kim = boss());
    saveList(collect(listed())->sortBy(fn (array $row): int => $row['widget'] === named(Payroll::class) ? 0 : 1)->values()->all());

    $kim->email = 'elsewhere@example.com';
    saveList(array_reverse(listed()));
    $kim->email = 'test@example.com';

    expect(array_keys(cells()))->toBe([named(Payroll::class), named(Note::class), named(People::class), named(Totals::class)]);
});

it('shows a widget added since the person last arranged theirs, and drops one that is gone', function () {
    $this->actingAs(boss());
    app(Preferences::class)->set(Preferences::dashboardKey(named(Dashboard::class)), [
        ['widget' => 'NoLongerHere', 'shown' => true],
        ['widget' => named(Note::class), 'shown' => true],
    ]);

    expect(array_keys(cells()))->toBe([named(Note::class), named(Totals::class), named(People::class), named(Payroll::class)]);
});

it('gives each person their own settings for a list, and three ways to the rest of it', function () {
    $this->actingAs($kim = boss());
    $people = collect([$kim, ...UserFactory::new()->count(6)->create()]);

    Livewire::test(People::class)->assertCanSeeTableRecords($people)->assertDontSee('Show more');

    Livewire::test(Dashboard::class)->callAction(settingsOf(People::class), ['rows' => 7])->assertHasFormErrors(['rows']);
    Livewire::test(Dashboard::class)->callAction(settingsOf(People::class), ['rows' => 5, 'more' => 'button', 'verified' => true])->assertHasNoFormErrors();
    Livewire::test(People::class)
        ->assertCanSeeTableRecords($people->take(5), inOrder: true)->assertCanNotSeeTableRecords($people->skip(5))
        ->assertSee('Show more')->call('showMore')
        ->assertCanSeeTableRecords($people)->assertDontSee('Show more');

    Livewire::test(Dashboard::class)->callAction(settingsOf(People::class), ['more' => 'none']);
    Livewire::test(People::class)->assertCanNotSeeTableRecords($people->skip(5))->assertDontSee('Show more');

    Livewire::test(Dashboard::class)->callAction(settingsOf(People::class), ['more' => 'pages']);
    Livewire::test(People::class)->assertCanNotSeeTableRecords($people->skip(5))->call('nextPage')->assertCanSeeTableRecords($people->skip(5));

    // Moving and hiding a widget leaves its settings alone; someone else keeps the defaults.
    Livewire::test(Dashboard::class)->call('hideWidget', named(People::class))->call('showWidget', named(People::class));
    expect(People::settings())->toBe(['rows' => 5, 'more' => 'pages', 'verified' => true]);

    $this->actingAs(UserFactory::new()->create());
    expect(People::settings())->toBe(['rows' => 10, 'more' => 'button', 'verified' => false]);

    $this->actingAs($kim);
    Livewire::test(Dashboard::class)->callAction('resetWidgets');
    expect(People::settings())->toBe(['rows' => 10, 'more' => 'button', 'verified' => false]);
});

it('offers a list\'s own default number of rows', function () {
    $list = new class
    {
        use HasListSettings;

        protected static function ownDefaultSettings(): array
        {
            return ['rows' => 8];
        }
    };

    expect($list::settingsSchema()[0]->getOptions())->toBe([5 => '5', 8 => '8', 10 => '10', 15 => '15', 25 => '25', 50 => '50']);
});

it('offers settings only for widgets that have them and that the person may see', function (string $widget) {
    $this->actingAs(UserFactory::new()->create());

    Livewire::test(Dashboard::class)->mountAction('widgetSettings', ['widget' => $widget])->assertNotFound();
})->with([
    'without settings' => fn (): string => named(Note::class),
    'not theirs to see' => fn (): string => named(Payroll::class),
    'not on the dashboard' => 'NoSuchWidget',
]);

it('arranges each dashboard separately, and the same widget placed twice separately', function () {
    $this->actingAs(boss());
    $second = named(Note::class).'-2';

    Livewire::test(Reports::class)->set('customizing', true)->assertSee('Hide Note (2)');
    Livewire::test(Reports::class)->assertSeeInOrder(['First note', 'Second note'])
        ->call('reorderWidgets', [$second, named(Note::class), named(Totals::class)]);
    Livewire::test(Reports::class)->assertSeeInOrder(['Second note', 'First note'])->call('hideWidget', $second);
    Livewire::test(Reports::class)->assertDontSee('Second note')->assertSee('First note');

    expect(array_keys(cells()))->toBe([named(Totals::class), named(People::class), named(Note::class), named(Payroll::class)]);
});

it('passes the page\'s filters to its widgets', function () {
    $this->actingAs(boss());

    Livewire::withQueryParams(['filters' => ['period' => 'This year']])->test(Reports::class)->assertSee('This year');
});

it('opens Customize from the tab, or from the user menu for whoever prefers that', function () {
    $this->actingAs(boss());
    $tab = 'class="fi-dp-tab"';

    $this->get(Dashboard::getUrl())->assertSee($tab, escape: false)->assertDontSee('customize=true');

    Livewire::test(Dashboard::class)->call('customizeFromMenu', true)->assertDispatched('refresh-topbar')->assertDontSeeHtml($tab);

    $this->get(Dashboard::getUrl())->assertDontSee($tab, escape: false)->assertSee(['Customize Dashboard', 'Customize Reports', 'customize=true']);
    Livewire::withQueryParams(['customize' => 'true'])->test(Dashboard::class)->assertSet('customizing', true);
});

it('keeps the tab where the user menu has no entry to replace it', function () {
    $this->actingAs(boss());
    app(Preferences::class)->set(Preferences::CUSTOMIZE_FROM_MENU, true);
    Filament::getPanel('admin')->userMenu(false);

    expect(Livewire::test(Dashboard::class)->instance()->hasCustomizeTab())->toBeTrue();
});

it('reads preferences once per request, and saves none with nobody signed in', function () {
    $preferences = app(Preferences::class);
    $preferences->set('anything', true);
    expect($preferences->get('anything', 'default'))->toBe('default')->and(DisplayPreference::query()->count())->toBe(0);

    $this->actingAs(boss());
    DB::enableQueryLog();
    foreach (range(1, 3) as $time) {
        People::settings();
    }
    expect(DB::getQueryLog())->toHaveCount(1);
});
