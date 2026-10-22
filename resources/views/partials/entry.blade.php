@php($type = $entry->typeTerm())

<div
    id="{{ $entry->slug() }}"
    @class(['fcl-entry-item', 'fcl-type-' . $entry->type, 'fcl-entry-item-dated' => $showDate ?? true])
    style="--fcl-type: var(--{{ $type['color'] }}-{{ $type['color'] === 'gray' ? 400 : 500 }}); --fcl-type-text: var(--{{ $type['color'] }}-600); --fcl-type-text-dark: var(--{{ $type['color'] }}-400)"
>
    @if ($type['icon'])
        <span class="fcl-entry-dot fcl-entry-dot-icon" title="{{ $type['label'] }}">
            <x-filament::icon :icon="$type['icon']" class="fcl-entry-dot-svg" />
            <span class="fcl-sr-only">{{ $type['label'] }}</span>
        </span>
    @else
        <span class="fcl-entry-dot" title="{{ $type['label'] }}">
            <span class="fcl-sr-only">{{ $type['label'] }}</span>
        </span>
    @endif

    <article @class(['fcl-entry', 'fcl-entry-highlight' => $entry->highlight])>
        @if ($showDate ?? true)
            <div class="fcl-entry-meta">
                @if ($entry->date)
                    <time datetime="{{ $entry->date->toIso8601String() }}">
                        {{ $entry->date->locale(app()->getLocale())->translatedFormat('j F Y') }}
                    </time>
                @else
                    <span>{{ __('filament-changelog::changelog.unreleased') }}</span>
                @endif
            </div>
        @endif

        <h3 class="fcl-entry-title">
            {{ $entry->title }}

            @if ($trackUnread && $entry->date)
                <span
                    class="fcl-unread-dot"
                    title="{{ __('filament-changelog::changelog.unread_marker') }}"
                    x-show="since !== null && since < {{ $entry->date->getTimestamp() }}"
                    x-cloak
                >
                    <span class="fcl-sr-only">{{ __('filament-changelog::changelog.unread_marker') }}</span>
                </span>
            @endif
        </h3>

        <div class="fi-prose fcl-entry-body">
            {{ $entry->html() }}
        </div>

        @if ($imageUrl)
            <img class="fcl-entry-image" src="{{ $imageUrl }}" alt="{{ $entry->title }}" loading="lazy">
        @endif

        @if ($entry->categories !== [])
            <div class="fcl-entry-categories">
                @foreach ($entry->categoryTerms() as $category)
                    <x-filament::badge :color="$category['color']" size="sm">
                        {{ $category['label'] }}
                    </x-filament::badge>
                @endforeach
            </div>
        @endif
    </article>
</div>
