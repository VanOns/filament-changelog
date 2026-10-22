<x-filament-panels::page>
    @if (! $hasEntries)
        <div class="fcl-changelog">
            <div class="fcl-empty">
                <p>{{ __('filament-changelog::changelog.empty.description') }}</p>
            </div>
        </div>
    @else
        <div
            class="fcl-changelog"
            x-data="{ since: null }"
            @if ($unread)
                x-init="
                    since = Number(localStorage.getItem(@js($unread['key']))) || {{ $unread['fallback'] }};
                    localStorage.setItem(@js($unread['key']), Math.max(Math.floor(Date.now() / 1000), {{ $unread['newest'] }}));
                    $dispatch('filament-changelog-opened');
                "
            @endif
        >
            @if ($groups === [])
                <div class="fcl-empty">
                    @if (trim($search) !== '')
                        <p>{{ __('filament-changelog::changelog.no_results', ['search' => trim($search)]) }}</p>
                    @else
                        <p>{{ __('filament-changelog::changelog.filters.no_results') }}</p>
                    @endif

                    <x-filament::link tag="button" size="sm" wire:click="clearFilters">
                        {{ $filtered ? __('filament-changelog::changelog.filters.clear') : __('filament-changelog::changelog.clear_search') }}
                    </x-filament::link>
                </div>
            @else
                <div class="fcl-timeline">
                    @foreach ($groups as $group)
                        <section class="fcl-group">
                            <header class="fcl-group-header">
                                <h2 class="fcl-group-title">{{ $group['label'] }}</h2>

                                @if ($group['description'])
                                    <p class="fcl-group-description">{{ $group['description'] }}</p>
                                @endif
                            </header>

                            <div class="fcl-entries">
                                @foreach ($group['entries'] as $entry)
                                    @include('filament-changelog::partials.entry', [
                                        'entry' => $entry,
                                        'trackUnread' => $unread !== null,
                                        'showDate' => $group['dated'],
                                        'imageUrls' => $this->getImageUrls($entry),
                                    ])
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif

            @if ($remaining > 0)
                <div class="fcl-more">
                    <x-filament::button color="gray" wire:click="showMore">
                        {{ __('filament-changelog::changelog.show_more') }}
                    </x-filament::button>
                </div>
            @endif
        </div>
    @endif
</x-filament-panels::page>
