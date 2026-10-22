<div class="fcl-filters">
    @if ($categories !== [])
        <x-filament::input.wrapper class="fcl-filter">
            <x-filament::input.select wire:model.live="filterCategory" :aria-label="__('filament-changelog::changelog.filters.all_categories')">
                <option value="">{{ __('filament-changelog::changelog.filters.all_categories') }}</option>
                @foreach ($categories as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    @endif

    @if (count($types) > 1)
        <x-filament::input.wrapper class="fcl-filter">
            <x-filament::input.select wire:model.live="filterType" :aria-label="__('filament-changelog::changelog.filters.all_types')">
                <option value="">{{ __('filament-changelog::changelog.filters.all_types') }}</option>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    @endif

    @include('filament-changelog::search')
</div>
