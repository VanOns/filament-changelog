<?php

namespace VanOns\FilamentChangelog\Pages;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use UnitEnum;
use VanOns\FilamentChangelog\Changelog;
use VanOns\FilamentChangelog\Entry;
use VanOns\FilamentChangelog\FilamentChangelogPlugin;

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
     * opened the page lives in localStorage under `key`, per set of scopes so panels with
     * other entries keep their own; without it, entries newer than `fallback` count as unread.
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

        $scopes = $plugin->getScopes();

        return [
            'key' => 'filament-changelog.last-opened.' . substr(sha1($user::class . ':' . $user->getAuthIdentifier() . ($scopes === null ? '' : ':' . implode(',', $scopes))), 0, 16),
            'newest' => $newest->getTimestamp(),
            'fallback' => now()->subDays((int) config('filament-changelog.unread.initial_days', 30))->getTimestamp(),
        ];
    }

    /**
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

    public function clearFilters(): void
    {
        $this->search = '';
        $this->filterType = '';
        $this->filterCategory = '';
        $this->visible = $this->perPage;
    }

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
