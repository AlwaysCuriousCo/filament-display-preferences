{{--
    The dashboard's widgets on a 12-column grid, one column below 64rem. In edit mode each gets a header with settings
    and hide buttons, and with a mouse it can be dragged by that header and resized by its side edges. A bar at the
    bottom opens Screen options and is where a widget is dropped to hide it. Each change is saved as it is made.
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $customizing = $this->customizing && filament()->auth()->check();
    $shown = array_filter($cells, fn (array $cell): bool => $cell['shown']);
    $minSpan = $this::WIDGET_MIN_SPAN;
    $columns = $this::WIDGET_GRID_COLUMNS;
@endphp

<div
    x-data="{
        optionsOpen: false,
        dragging: false,
        sortables: [],
        init() {
            const group = 'dashboard-widgets'
            const draggable = '[data-widget]'

            // Touch screens reorder in the list instead, where dragging does not get in the way of scrolling.
            if (! window.matchMedia('(pointer: fine)').matches) return

            this.sortables = [
                Sortable.create(this.$refs.grid, {
                    group,
                    draggable,
                    handle: '[data-widget-handle]',
                    animation: 200,
                    ghostClass: 'fi-dp-ghost',
                    onStart: () => { this.dragging = true; this.optionsOpen = false },
                    onEnd: (event) => {
                        this.dragging = false

                        if (event.to === event.from && event.oldDraggableIndex !== event.newDraggableIndex) {
                            this.$wire.reorderWidgets([...this.$refs.grid.querySelectorAll(draggable)].map((cell) => cell.dataset.widget))
                        }
                    },
                }),
                Sortable.create(this.$refs.bin, {
                    group,
                    draggable,
                    sort: false,
                    onAdd: (event) => this.$wire.hideWidget(event.item.dataset.widget),
                }),
            ]
        },
        destroy() {
            this.sortables.forEach((sortable) => sortable.destroy())
        },
        clamp: (span) => Math.max({{ $minSpan }}, Math.min({{ $columns }}, span)),
        towardsEnd() {
            return getComputedStyle(this.$refs.grid).direction === 'rtl' ? -1 : 1
        },
        resize(event, direction) {
            const cell = event.target.closest('[data-widget]')
            const from = Number(cell.dataset.span)
            const column = (this.$refs.grid.clientWidth + parseFloat(getComputedStyle(this.$refs.grid).columnGap)) / {{ $columns }}
            const sign = direction * this.towardsEnd()
            let span = from

            event.target.setPointerCapture(event.pointerId)
            event.target.onpointermove = (move) => {
                span = this.clamp(from + Math.round((sign * (move.clientX - event.clientX)) / column))
                cell.style.setProperty('--fi-dp-span', span)
            }
            event.target.onlostpointercapture = () => {
                event.target.onpointermove = event.target.onlostpointercapture = null
                this.save(cell, span)
            }
        },
        step(event, by) {
            const cell = event.target.closest('[data-widget]')

            this.save(cell, this.clamp(Number(cell.dataset.span) + by * this.towardsEnd()))
        },
        save(cell, span) {
            if (span === Number(cell.dataset.span)) return

            cell.dataset.span = span
            cell.style.setProperty('--fi-dp-span', span)
            this.$wire.resizeWidget(cell.dataset.widget, span)
        },
        escape() {
            if (this.optionsOpen) return (this.optionsOpen = false)
            if (this.$wire.customizing && ! this.dragging && ! this.$wire.mountedActions.length) this.$wire.set('customizing', false)
        },
    }"
    x-on:keydown.escape.window="escape()"
    @class(['fi-dp-dashboard', 'fi-dp-customizing' => $customizing])
>
    <div x-ref="grid" class="fi-dp-grid">
        @foreach ($shown as $cell)
            <div
                wire:key="widget-{{ $cell['name'] }}"
                data-widget="{{ $cell['name'] }}"
                data-span="{{ $cell['span'] }}"
                style="--fi-dp-span: {{ $cell['span'] }}"
                class="fi-dp-cell"
            >
                @if ($customizing)
                    <div wire:key="header-{{ $cell['name'] }}" class="fi-dp-cell-header">
                        <div data-widget-handle class="fi-dp-handle">
                            <x-filament::icon :icon="Heroicon::Bars3" />
                            <span>{{ $cell['label'] }}</span>
                        </div>
                        @if ($cell['settings'] !== null)
                            {{ ($this->widgetSettingsAction)(['widget' => $cell['name']]) }}
                        @endif
                        <x-filament::icon-button
                            color="gray"
                            size="sm"
                            :icon="Heroicon::OutlinedEyeSlash"
                            :label="__('filament-display-preferences::messages.hide_widget', ['widget' => $cell['label']])"
                            :tooltip="__('filament-display-preferences::messages.hide')"
                            wire:click="hideWidget('{{ $cell['name'] }}')"
                        />
                    </div>

                    @foreach (['start' => -1, 'end' => 1] as $side => $direction)
                        <div
                            wire:key="edge-{{ $cell['name'] }}-{{ $side }}"
                            @if ($direction === 1)
                                role="slider"
                                tabindex="0"
                                aria-label="{{ __('filament-display-preferences::messages.width', ['widget' => $cell['label']]) }}"
                                aria-valuemin="{{ $minSpan }}"
                                aria-valuemax="{{ $columns }}"
                                aria-valuenow="{{ $cell['span'] }}"
                                x-on:keydown.left.prevent="step($event, -1)"
                                x-on:keydown.right.prevent="step($event, 1)"
                            @endif
                            x-on:pointerdown.prevent="resize($event, {{ $direction }})"
                            class="fi-dp-edge fi-dp-edge-{{ $side }}"
                        ></div>
                    @endforeach
                @endif

                {{-- While editing, the widget itself is for looking at only. New settings give it a new key, so it loads afresh. --}}
                @php($key = $cell['name'] . '-' . md5((string) json_encode($cell['settings'])))
                <div wire:key="content-{{ $key }}" @if ($customizing) inert @endif>
                    @livewire($cell['widget'], $cell['properties'], key($key))
                </div>
            </div>
        @endforeach
    </div>

    @if ($customizing && $shown === [])
        <p class="fi-dp-empty">{{ __('filament-display-preferences::messages.empty') }}</p>
    @endif

    <div class="fi-dp-bar" x-on:click.outside="optionsOpen = false">
        <div
            x-cloak
            x-show="optionsOpen"
            x-transition.opacity.duration.150ms
            id="fi-dp-options"
            role="group"
            aria-label="{{ __('filament-display-preferences::messages.options.label') }}"
            class="fi-dp-options"
        >
            <p class="fi-dp-options-heading">{{ __('filament-display-preferences::messages.options.heading') }}</p>
            <div class="fi-dp-options-widgets">
                @foreach (collect($cells)->sortBy('label') as $cell)
                    <label wire:key="option-{{ $cell['name'] }}" class="fi-dp-option">
                        {{-- Hiding a widget from its header changes this too, so it is matched up each time the panel opens. --}}
                        <x-filament::input.checkbox
                            :checked="$cell['shown']"
                            :data-shown="$cell['shown'] ? 'true' : 'false'"
                            x-effect="optionsOpen && ($el.checked = $el.dataset.shown === 'true')"
                            x-on:change="$el.checked ? $wire.showWidget('{{ $cell['name'] }}') : $wire.hideWidget('{{ $cell['name'] }}')"
                        />
                        {{ $cell['label'] }}
                    </label>
                @endforeach
            </div>
            @if ($this->canCustomizeFromMenu())
                <label class="fi-dp-option fi-dp-options-section">
                    <x-filament::input.checkbox :checked="! $this->hasCustomizeTab()" x-on:change="$wire.customizeFromMenu($el.checked)" />
                    {{ __('filament-display-preferences::messages.options.from_menu') }}
                </label>
            @endif
            @if ($customizing)
                <div class="fi-dp-options-section fi-dp-options-actions">
                    {{ $this->arrangeWidgetsAction }}
                    @if ($this->resetWidgetsAction->isVisible())
                        {{ $this->resetWidgetsAction }}
                    @endif
                </div>
            @endif
        </div>

        {{-- A widget dropped here lands in this element until the page redraws, so it is kept out of sight. --}}
        <div x-ref="bin" x-bind:class="dragging && 'fi-dp-bin-active'" class="fi-dp-bin">
            <x-filament::button color="gray" :icon="Heroicon::OutlinedAdjustmentsHorizontal" aria-controls="fi-dp-options" x-bind:aria-expanded="optionsOpen" x-on:click="optionsOpen = ! optionsOpen">
                <span x-text="dragging ? @js(__('filament-display-preferences::messages.drop_to_hide')) : @js(__('filament-display-preferences::messages.options.label'))">{{ __('filament-display-preferences::messages.options.label') }}</span>
            </x-filament::button>
        </div>
        <x-filament::button :icon="Heroicon::Check" wire:click="$set('customizing', false)">{{ __('filament-display-preferences::messages.done') }}</x-filament::button>
    </div>
</div>
