<span
    x-data="{ unread: false }"
    x-init="unread = {{ $state['newest'] }} > (Number(localStorage.getItem({{ \Illuminate\Support\Js::from($state['key']) }})) || {{ $state['fallback'] }})"
    x-on:filament-changelog-opened.window="unread = false"
    x-show="unread"
    x-cloak
    class="{{ $class }}"
>
    <span class="fcl-sr-only">{{ __('filament-changelog::changelog.unread_marker') }}</span>
</span>
