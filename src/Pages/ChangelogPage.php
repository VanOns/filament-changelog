<?php

namespace VanOns\FilamentChangelog\Pages;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;
use VanOns\FilamentChangelog\Changelog;
use VanOns\FilamentChangelog\Entry;
use VanOns\FilamentChangelog\FilamentChangelogPlugin;

/**
 * The "What's new" page: the entries as a timeline, with search, filters and unread markers.
 */
class ChangelogPage extends Page
{
    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'type', except: '')]
    public string $filterType = '';

    #[Url(as: 'category', except: '')]
    public string $filterCategory = '';

    #[Locked]
    public int $visible = 50;

    protected static ?string $slug = 'changelog';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';

    protected string $view = 'filament-changelog::pages.changelog';

    protected int $perPage = 50;

    /**
     * Whether the changelog is on in this panel and the user may open it.
     */
    public static function canAccess(): bool
    {
        $plugin = FilamentChangelogPlugin::current();

        return $plugin->isEnabled() && $plugin->isAuthorized();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return FilamentChangelogPlugin::current()->hasNavigation();
    }

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return FilamentChangelogPlugin::current()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return FilamentChangelogPlugin::current()->getNavigationSort() ?? parent::getNavigationSort();
    }

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return FilamentChangelogPlugin::current()->getNavigationIcon() ?? parent::getNavigationIcon();
    }

    public static function getNavigationLabel(): string
    {
        return __('filament-changelog::changelog.title');
    }

    public function getTitle(): string | Htmlable
    {
        return __('filament-changelog::changelog.title');
    }

    /**
     * What the browser needs to tell which entries are unread. The moment the user last
     * opened the page lives in localStorage under `key`; without it, entries newer than
     * `fallback` count as unread.
     *
     * @return array{key: string, newest: int, fallback: int}|null
     */
    public static function unreadState(): ?array
    {
        $user = Filament::auth()->user();
        $newest = Arr::first(app(Changelog::class)->entries(), fn (Entry $entry): bool => $entry->isReleased())?->date;
        $plugin = FilamentChangelogPlugin::current();

        if (!$user || !$newest || !$plugin->isUnreadEnabled()) {
            return null;
        }

        return [
            'key' => static::unreadKey($user, $plugin->getScopes()),
            'newest' => $newest->getTimestamp(),
            'fallback' => now()->subDays((int) config('filament-changelog.unread.initial_days', 30))->getTimestamp(),
        ];
    }

    /**
     * The localStorage key for when the user last opened the page, per set of scopes so panels
     * with other entries keep their own. Without scopes, it's the key from before scopes existed.
     *
     * @param  list<string>|null  $scopes
     */
    protected static function unreadKey(Authenticatable $user, ?array $scopes): string
    {
        $identity = $user::class . ':' . $user->getAuthIdentifier();

        if ($scopes !== null) {
            $identity .= ':' . implode(',', $scopes);
        }

        return 'filament-changelog.last-opened.' . substr(sha1($identity), 0, 16);
    }

    /**
     * The URLs of the entry's images, served by the panel's image route.
     *
     * @return list<string>
     */
    public function getImageUrls(Entry $entry): array
    {
        $panel = Filament::getCurrentPanel();

        if (!$panel) {
            return [];
        }

        return array_map(fn (string $image): string => $panel->route('changelog.image', ['path' => $image]), $entry->images);
    }

    public function updatedSearch(): void
    {
        $this->visible = $this->perPage;
    }

    public function updatedFilterType(): void
    {
        $this->visible = $this->perPage;
    }

    public function updatedFilterCategory(): void
    {
        $this->visible = $this->perPage;
    }

    /**
     * Reset the search and both filters.
     */
    public function clearFilters(): void
    {
        $this->search = '';
        $this->filterType = '';
        $this->filterCategory = '';
        $this->visible = $this->perPage;
    }

    /**
     * Show the next page of entries.
     */
    public function showMore(): void
    {
        $this->visible += $this->perPage;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $changelog = app(Changelog::class);
        $entries = $changelog->filter(search: $this->search, type: $this->filterType, category: $this->filterCategory);

        return [
            'hasEntries' => $changelog->entries() !== [],
            'groups' => $changelog->groups(array_slice($entries, 0, $this->visible)),
            'remaining' => max(0, count($entries) - $this->visible),
            'unread' => static::unreadState(),
            'filtered' => $this->filterType !== '' || $this->filterCategory !== '',
        ];
    }
}
