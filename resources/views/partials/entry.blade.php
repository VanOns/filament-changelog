@php($type = $entry->typeTerm())

<div
    id="{{ $entry->slug() }}"
    class="fcl-entry-item fcl-type-{{ $entry->type }}"
    style="--fcl-type: var(--{{ $type['color'] }}-{{ $type['color'] === 'gray' ? 400 : 500 }})"
>
    <span class="fcl-entry-dot" aria-hidden="true"></span>

    <div class="fcl-entry-meta">
        @if ($entry->date)
            <time datetime="{{ $entry->date->toIso8601String() }}">
                {{ $entry->date->locale(app()->getLocale())->translatedFormat('j F Y') }}
            </time>
        @else
            <span>{{ __('filament-changelog::changelog.unreleased') }}</span>
        @endif
        <span aria-hidden="true">·</span>
        <span class="fcl-entry-type">{{ $type['label'] }}</span>

        @foreach ($entry->categoryTerms() as $category)
            <span aria-hidden="true">·</span>
            <span class="fcl-entry-category">{{ $category['label'] }}</span>
        @endforeach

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
    </div>

    <article @class(['fcl-entry', 'fcl-entry-highlight' => $entry->highlight])>
        <h3 class="fcl-entry-title">{{ $entry->title }}</h3>

        <div class="fi-prose fcl-entry-body">
            {{ $entry->html() }}
        </div>

        @if ($imageUrl)
            <img class="fcl-entry-image" src="{{ $imageUrl }}" alt="{{ $entry->title }}" loading="lazy">
        @endif
    </article>
</div>
