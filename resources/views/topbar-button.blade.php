<x-filament::icon-button
    class="fcl-topbar-btn"
    color="gray"
    :icon="$icon"
    icon-size="lg"
    tag="a"
    :href="$url"
    :label="$label"
    :tooltip="$label"
>
    @if ($unread)
        <x-slot name="badge">
            @include('filament-changelog::partials.unread-dot', ['state' => $unread, 'class' => 'fcl-topbar-dot'])
        </x-slot>
    @endif
</x-filament::icon-button>
