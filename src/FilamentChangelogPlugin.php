<?php

namespace VanOns\FilamentChangelog;

use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use UnitEnum;
use VanOns\FilamentChangelog\Http\Controllers\ImageController;
use VanOns\FilamentChangelog\Pages\ChangelogPage;
use VanOns\FilamentChangelog\Widgets\LatestChangesWidget;

/**
 * Adds the changelog page, its topbar button, user menu item and dashboard widget to a panel.
 */
class FilamentChangelogPlugin implements Plugin
{
    use EvaluatesClosures;

    protected bool | Closure $enabled = true;

    protected bool | Closure $topbarButton = true;

    protected bool | Closure $navigation = false;

    protected string | UnitEnum | Closure | null $navigationGroup = null;

    protected int | Closure | null $navigationSort = null;

    protected string | BackedEnum | Closure | null $navigationIcon = null;

    protected bool | Closure $userMenuItem = false;

    protected bool $dashboardWidget = false;

    protected bool | Closure | null $unread = null;

    protected ?Closure $authorization = null;

    /**
     * @var string|list<string>|Closure|null
     */
    protected string | array | Closure | null $scope = null;

    /**
     * A new instance, to register in a panel provider.
     */
    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * The plugin of the current panel, or a default instance when the panel doesn't have it.
     */
    public static function current(): static
    {
        $plugin = Filament::getCurrentPanel()?->hasPlugin('filament-changelog')
            ? Filament::getCurrentPanel()->getPlugin('filament-changelog')
            : null;

        return $plugin instanceof static ? $plugin : static::make();
    }

    /**
     * The id Filament registers the plugin under.
     */
    public function getId(): string
    {
        return 'filament-changelog';
    }

    /**
     * Turn the changelog on or off in this panel. The `enabled` config value turns it off everywhere.
     */
    public function enabled(bool | Closure $condition = true): static
    {
        $this->enabled = $condition;

        return $this;
    }

    /**
     * Show a button left of the user menu, with a dot when there are unread entries.
     */
    public function topbarButton(bool | Closure $condition = true): static
    {
        $this->topbarButton = $condition;

        return $this;
    }

    /**
     * Add the page to the sidebar navigation.
     */
    public function navigation(bool | Closure $condition = true): static
    {
        $this->navigation = $condition;

        return $this;
    }

    /**
     * The sidebar group of the navigation item.
     */
    public function navigationGroup(string | UnitEnum | Closure | null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    /**
     * The position of the navigation item in its group.
     */
    public function navigationSort(int | Closure | null $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    /**
     * The icon of the navigation item, the topbar button, the user menu item and the widget.
     */
    public function navigationIcon(string | BackedEnum | Closure | null $icon): static
    {
        $this->navigationIcon = $icon;

        return $this;
    }

    /**
     * Add a "What's new" item, with a dot for unread entries, to the user menu.
     */
    public function userMenuItem(bool | Closure $condition = true): static
    {
        $this->userMenuItem = $condition;

        return $this;
    }

    /**
     * Add the latest changes widget to the dashboard. Not a closure: widgets are registered with the panel.
     */
    public function dashboardWidget(bool $condition = true): static
    {
        $this->dashboardWidget = $condition;

        return $this;
    }

    /**
     * Toggle the unread dots. Defaults to the `unread.enabled` config value.
     */
    public function unread(bool | Closure $condition = true): static
    {
        $this->unread = $condition;

        return $this;
    }

    /**
     * Decide who can open the changelog. Takes precedence over the `permission` config value.
     */
    public function authorize(Closure $callback): static
    {
        $this->authorization = $callback;

        return $this;
    }

    /**
     * Only show entries with one of these scopes, and entries without a scope. Null shows every entry.
     *
     * @param  string|list<string>|Closure|null  $scope
     */
    public function scope(string | array | Closure | null $scope): static
    {
        $this->scope = $scope;

        return $this;
    }

    /**
     * Register the page, the image route, the render hooks, the widget and the user menu item.
     */
    public function register(Panel $panel): void
    {
        if (!config('filament-changelog.enabled', true)) {
            return;
        }

        $panel->pages([
            ChangelogPage::class,
        ]);

        $panel->authenticatedRoutes(function (): void {
            Route::get('changelog/{path}', ImageController::class)
                ->where('path', 'images/.+')
                ->name('changelog.image');
        });

        // Filters and search sit in the page header, level with the title.
        $panel->renderHook(
            PanelsRenderHook::PAGE_HEADER_ACTIONS_AFTER,
            fn (): View | string => app(Changelog::class)->entries() !== [] ? view('filament-changelog::filters', app(Changelog::class)->filterOptions()) : '',
            scopes: ChangelogPage::class,
        );

        $panel->renderHook(
            PanelsRenderHook::USER_MENU_BEFORE,
            fn (): View | string => $this->hasTopbarButton() && ChangelogPage::canAccess() ? $this->renderTopbarButton() : '',
        );

        if ($this->dashboardWidget) {
            $panel->widgets([
                LatestChangesWidget::class,
            ]);
        }

        if ($this->userMenuItem !== false) {
            $panel->userMenuItems([
                'changelog' => Action::make('changelog')
                    ->label(fn (): Htmlable => $this->renderUserMenuLabel())
                    ->icon(fn (): string | BackedEnum | Htmlable | null => ChangelogPage::getNavigationIcon())
                    ->url(fn (): string => ChangelogPage::getUrl())
                    ->visible(fn (): bool => $this->hasUserMenuItem() && ChangelogPage::canAccess()),
            ]);
        }
    }

    /**
     * Nothing to boot; required by the plugin contract.
     */
    public function boot(Panel $panel): void
    {
    }

    protected function renderTopbarButton(): View
    {
        return view('filament-changelog::topbar-button', [
            'url' => ChangelogPage::getUrl(),
            'icon' => ChangelogPage::getNavigationIcon(),
            'label' => __('filament-changelog::changelog.title'),
            'unread' => ChangelogPage::unreadState(),
        ]);
    }

    /**
     * The title, followed by a dot the browser shows when there are unread entries.
     */
    protected function renderUserMenuLabel(): Htmlable
    {
        $state = ChangelogPage::unreadState();
        $dot = $state ? view('filament-changelog::partials.unread-dot', ['state' => $state, 'class' => 'fcl-menu-dot'])->render() : '';

        return new HtmlString(e(__('filament-changelog::changelog.title')) . $dot);
    }

    /**
     * Whether the topbar button shows, after evaluating a closure.
     */
    public function hasTopbarButton(): bool
    {
        return (bool) $this->evaluate($this->topbarButton);
    }

    /**
     * Whether the user menu item shows, after evaluating a closure.
     */
    public function hasUserMenuItem(): bool
    {
        return (bool) $this->evaluate($this->userMenuItem);
    }

    /**
     * Whether the page shows in the sidebar navigation.
     */
    public function hasNavigation(): bool
    {
        return (bool) $this->evaluate($this->navigation);
    }

    /**
     * The sidebar group, or null for none.
     */
    public function getNavigationGroup(): string | UnitEnum | null
    {
        return $this->evaluate($this->navigationGroup);
    }

    /**
     * The position in the sidebar group, or null for Filament's default.
     */
    public function getNavigationSort(): ?int
    {
        return $this->evaluate($this->navigationSort);
    }

    /**
     * The configured icon, or null for the page's default megaphone.
     */
    public function getNavigationIcon(): string | BackedEnum | null
    {
        return $this->evaluate($this->navigationIcon);
    }

    /**
     * The scopes whose entries this panel shows, or null for every entry.
     *
     * @return list<string>|null
     */
    public function getScopes(): ?array
    {
        $scope = $this->evaluate($this->scope);

        return $scope === null ? null : array_values(array_map(strval(...), (array) $scope));
    }

    /**
     * Whether unread dots show: the plugin setting, else the `unread.enabled` config value.
     */
    public function isUnreadEnabled(): bool
    {
        return (bool) $this->evaluate($this->unread ?? config('filament-changelog.unread.enabled', true));
    }

    /**
     * Whether the changelog is on: the `enabled` config value and the plugin's `enabled()`.
     */
    public function isEnabled(): bool
    {
        return config('filament-changelog.enabled', true) && $this->evaluate($this->enabled);
    }

    /**
     * Whether the current user may open the changelog: the `authorize()` closure, else the `permission` gate.
     */
    public function isAuthorized(): bool
    {
        if ($this->authorization) {
            return (bool) $this->evaluate($this->authorization);
        }

        $permission = config('filament-changelog.permission');

        if (!$permission) {
            return true;
        }

        $user = Filament::auth()->user();

        return $user !== null && Gate::forUser($user)->allows($permission);
    }
}
