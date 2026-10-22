@php
    $type = $entry->typeTerm();
    $linkUrl = $entry->linkUrl();
@endphp

<div
    id="{{ $entry->slug() }}"
    @class(['fcl-entry-item', 'fcl-type-' . $entry->type, 'fcl-entry-item-dated' => $showDate ?? true])
    style="--fcl-type: var(--{{ $type['color'] }}-{{ $type['color'] === 'gray' ? 400 : 500 }}); --fcl-type-text: var(--{{ $type['color'] }}-600); --fcl-type-text-dark: var(--{{ $type['color'] }}-400)"
>
    <span
        @class(['fcl-entry-dot', 'fcl-entry-dot-icon' => $type['icon']])
        x-tooltip="{ content: @js($type['label']), theme: $store.theme }"
    >
        @if ($type['icon'])
            <x-filament::icon :icon="$type['icon']" class="fcl-entry-dot-svg" />
        @endif

        <span class="fcl-sr-only">{{ $type['label'] }}</span>
    </span>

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

        @if ($imageUrls !== [])
            @php
                $total = count($imageUrls);
                $alts = array_map(
                    fn (int $number): string => $total > 1
                        ? __('filament-changelog::changelog.image_alt', ['title' => $entry->title, 'number' => $number, 'total' => $total])
                        : $entry->title,
                    range(1, $total),
                );
            @endphp

            {{-- One image full width, more in a swipe strip with arrows and dots; a click opens the lightbox --}}
            <div
                @class(['fcl-entry-media', 'fcl-entry-gallery' => $total > 1])
                x-data="{
                    active: 0,
                    lightbox: false,
                    current: 0,
                    total: {{ $total }},
                    update() {
                        const items = [...this.$refs.strip.children];
                        const left = this.$refs.strip.scrollLeft;

                        this.active = items.reduce((best, item, index) => Math.abs(item.offsetLeft - left) < Math.abs(items[best].offsetLeft - left) ? index : best, 0);
                    },
                    go(index) {
                        this.$refs.strip.scrollTo({ left: this.$refs.strip.children[index].offsetLeft, behavior: 'smooth' });
                    },
                    open(event, index) {
                        if (event.metaKey || event.ctrlKey || event.shiftKey) {
                            return;
                        }

                        event.preventDefault();
                        this.current = index;
                        this.lightbox = true;
                    },
                    close() {
                        this.lightbox = false;

                        if (this.total > 1) {
                            this.go(this.current);
                        }
                    },
                    step(delta) {
                        this.current = (this.current + delta + this.total) % this.total;
                    },
                }"
            >
                <div class="fcl-entry-strip-wrap">
                    <div class="fcl-entry-strip" x-ref="strip" x-on:scroll.debounce.50ms="update()">
                        @foreach ($imageUrls as $imageUrl)
                            <a class="fcl-entry-image-link" href="{{ $imageUrl }}" target="_blank" rel="noopener" x-on:click="open($event, {{ $loop->index }})">
                                <img class="fcl-entry-image" src="{{ $imageUrl }}" alt="{{ $alts[$loop->index] }}" loading="lazy">
                            </a>
                        @endforeach
                    </div>

                    @if ($total > 1)
                        <button type="button" class="fcl-strip-arrow fcl-strip-arrow-prev" x-show="active > 0" x-cloak x-transition.opacity.duration.150ms x-on:click="go(active - 1)" aria-label="{{ __('filament-changelog::changelog.images.previous') }}">
                            <x-filament::icon icon="heroicon-m-chevron-left" class="fcl-arrow-icon" />
                        </button>

                        <button type="button" class="fcl-strip-arrow fcl-strip-arrow-next" x-show="active < total - 1" x-transition.opacity.duration.150ms x-on:click="go(active + 1)" aria-label="{{ __('filament-changelog::changelog.images.next') }}">
                            <x-filament::icon icon="heroicon-m-chevron-right" class="fcl-arrow-icon" />
                        </button>
                    @endif
                </div>

                @if ($total > 1)
                    <div class="fcl-gallery-dots">
                        @foreach ($imageUrls as $imageUrl)
                            <button
                                type="button"
                                class="fcl-gallery-dot"
                                x-bind:class="{ 'fcl-gallery-dot-active': active === {{ $loop->index }} }"
                                x-on:click="go({{ $loop->index }})"
                                aria-label="{{ $alts[$loop->index] }}"
                            ></button>
                        @endforeach
                    </div>
                @endif

                <template x-teleport="body">
                    <div
                        class="fcl-lightbox"
                        role="dialog"
                        aria-modal="true"
                        aria-label="{{ $entry->title }}"
                        x-show="lightbox"
                        x-cloak
                        x-transition.opacity.duration.200ms
                        x-trap.noscroll="lightbox"
                        x-on:keydown.escape.window="lightbox && close()"
                        @if ($total > 1)
                            x-on:keydown.left.window="lightbox && step(-1)"
                            x-on:keydown.right.window="lightbox && step(1)"
                        @endif
                    >
                        <div class="fcl-lightbox-bar">
                            <span class="fcl-lightbox-title">{{ $entry->title }}</span>

                            @if ($total > 1)
                                <span class="fcl-lightbox-counter" x-text="(current + 1) + ' / ' + total"></span>
                            @endif

                            <button type="button" class="fcl-lightbox-button fcl-lightbox-close" x-on:click="close()" aria-label="{{ __('filament-changelog::changelog.images.close') }}">
                                <x-filament::icon icon="heroicon-m-x-mark" class="fcl-arrow-icon" />
                            </button>
                        </div>

                        {{-- The images share one grid cell, so switching cross-fades without jumping --}}
                        <div class="fcl-lightbox-stage" x-on:click.self="close()">
                            @foreach ($imageUrls as $imageUrl)
                                <img
                                    class="fcl-lightbox-image"
                                    src="{{ $imageUrl }}"
                                    alt="{{ $alts[$loop->index] }}"
                                    loading="lazy"
                                    x-show="current === {{ $loop->index }}"
                                    x-transition.opacity.duration.200ms
                                >
                            @endforeach

                            @if ($total > 1)
                                <button type="button" class="fcl-lightbox-button fcl-lightbox-prev" x-on:click="step(-1)" aria-label="{{ __('filament-changelog::changelog.images.previous') }}">
                                    <x-filament::icon icon="heroicon-m-chevron-left" class="fcl-arrow-icon" />
                                </button>

                                <button type="button" class="fcl-lightbox-button fcl-lightbox-next" x-on:click="step(1)" aria-label="{{ __('filament-changelog::changelog.images.next') }}">
                                    <x-filament::icon icon="heroicon-m-chevron-right" class="fcl-arrow-icon" />
                                </button>
                            @endif
                        </div>
                    </div>
                </template>
            </div>
        @endif

        @if ($entry->categories !== [] || $linkUrl)
            <div class="fcl-entry-footer">
                @if ($entry->categories !== [])
                    <div class="fcl-entry-categories">
                        @foreach ($entry->categoryTerms() as $category)
                            <x-filament::badge :color="$category['color']" size="sm">
                                {{ $category['label'] }}
                            </x-filament::badge>
                        @endforeach
                    </div>
                @endif

                @if ($linkUrl)
                    <x-filament::link
                        class="fcl-entry-link"
                        :href="$linkUrl"
                        :target="$entry->linkIsExternal() ? '_blank' : null"
                        icon="heroicon-m-arrow-right"
                        icon-position="after"
                        size="sm"
                    >
                        {{ __('filament-changelog::changelog.link') }}
                    </x-filament::link>
                @endif
            </div>
        @endif
    </article>
</div>
