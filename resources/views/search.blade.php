<x-filament::input.wrapper
    class="fcl-search"
    prefix-icon="heroicon-m-magnifying-glass"
    x-data="{ filled: false }"
    x-init="filled = $el.querySelector('input').value !== ''"
>
    <x-filament::input
        type="search"
        wire:model.live.debounce.300ms="search"
        :placeholder="__('filament-changelog::changelog.search')"
        x-on:input="filled = $event.target.value !== ''"
    />

    <button
        type="button"
        class="fcl-search-clear"
        x-show="filled"
        x-cloak
        x-on:click="filled = false; $wire.set('search', ''); $el.closest('.fcl-search').querySelector('input').focus()"
        aria-label="{{ __('filament-changelog::changelog.clear_search') }}"
    >
        <x-filament::icon icon="heroicon-m-x-mark" class="fcl-search-clear-icon" />
    </button>
</x-filament::input.wrapper>
