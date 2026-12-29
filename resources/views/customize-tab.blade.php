@php
    use Filament\Support\Icons\Heroicon;
@endphp

<div class="fi-dp-tab-ctn">
    <button type="button" wire:click="$toggle('customizing')" aria-pressed="{{ $customizing ? 'true' : 'false' }}" class="fi-dp-tab">
        {{ __('filament-display-preferences::messages.customize') }}
        <x-filament::icon :icon="$customizing ? Heroicon::ChevronUp : Heroicon::ChevronDown" />
    </button>
</div>
