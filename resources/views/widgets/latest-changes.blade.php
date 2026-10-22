<x-filament-widgets::widget>
    <x-filament::section
        :heading="__('filament-changelog::changelog.title')"
        :icon="$icon"
    >
        <x-slot name="afterHeader">
            <x-filament::link :href="$url" size="sm">
                {{ __('filament-changelog::changelog.widget.view_all') }}
            </x-filament::link>
        </x-slot>

        @if ($entries === [])
            <p class="fcl-widget-empty">{{ __('filament-changelog::changelog.empty.description') }}</p>
        @else
            <ul class="fcl-widget">
                @foreach ($entries as $entry)
                    <li>
                        <a class="fcl-widget-item" href="{{ $url }}#{{ $entry->slug() }}">
                            <span class="fcl-widget-title">{{ $entry->title }}</span>

                            <span class="fcl-widget-meta">
                                <x-filament::badge :color="$entry->typeTerm()['color']" size="sm">
                                    {{ $entry->typeTerm()['label'] }}
                                </x-filament::badge>

                                @foreach ($entry->categoryTerms() as $category)
                                    <x-filament::badge :color="$category['color']" size="sm">
                                        {{ $category['label'] }}
                                    </x-filament::badge>
                                @endforeach

                                @if ($entry->date)
                                    <time datetime="{{ $entry->date->toIso8601String() }}">
                                        {{ $entry->date->locale(app()->getLocale())->translatedFormat('j M') }}
                                    </time>
                                @else
                                    <span>{{ __('filament-changelog::changelog.unreleased') }}</span>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
