<x-filament::input.wrapper class="fcl-search" prefix-icon="heroicon-m-magnifying-glass">
    <x-filament::input
        type="search"
        wire:model.live.debounce.300ms="search"
        :placeholder="__('filament-changelog::changelog.search')"
    />
</x-filament::input.wrapper>
