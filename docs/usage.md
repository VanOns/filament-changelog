# Usage

## Panel

Register the plugin in your panel provider:

```php
use VanOns\FilamentChangelog\FilamentChangelogPlugin;

$panel->plugins([
    FilamentChangelogPlugin::make(),
]);
```

This adds a **What's new** page to the panel, at `/<panel path>/changelog`, and a button to it left of the user menu. The path is fixed, so links to an entry (`/admin/changelog#paginas-inplannen`) keep working in every project. The button shows a dot when there are entries the user hasn't seen yet. The page lists the entries newest first, grouped by release when entries have a `version`, and by day otherwise. On wide screens, the group's date or version stays in view on the left while scrolling. Highlighted entries stand out, and entries added since the user's previous visit are marked. A search field in the header finds entries whose title, text or version contain every word you type, in any order; case, accents and punctuation don't matter. Next to it are a category filter, when entries have categories, and a type filter, when entries use more than one type. Entries without a category only show when no category is selected. The page shows 50 entries, with a **Show more** button for the rest.

### Options

```php
FilamentChangelogPlugin::make()
    // Turn the changelog off in this panel (on by default), e.g. per tenant:
    ->enabled(fn (): bool => Filament::getTenant()?->changelog_enabled ?? true)

    // Button left of the user menu (on by default, accepts a closure):
    ->topbarButton(false)

    // Sidebar navigation item (off by default, all accept a closure):
    ->navigation()
    ->navigationGroup('Help')
    ->navigationSort(100)
    ->navigationIcon('heroicon-o-megaphone')

    // "What's new" item in the user menu, with a dot for unread entries (accepts a closure):
    ->userMenuItem()

    // Latest changes widget on the dashboard (off by default):
    ->dashboardWidget()

    // Unread dots, overrides the `unread.enabled` config value:
    ->unread(false)

    // Who can open the page, overrides the `permission` config value:
    ->authorize(fn (): bool => auth()->user()->isAdmin())

    // Only entries with one of these scopes, and entries without one (every entry by default):
    ->scope('branches'),
```

The page title and labels come from the language files (`What's new` / `Wat is er nieuw`). Publish them to change the wording.

## Turning it off

Set `CHANGELOG_ENABLED=false` in the `.env` (config `enabled`) to turn the changelog off in every panel: no page, topbar button, user menu item or widget. To turn it off in one panel, or per tenant, use the plugin's `enabled()` method; a closure is checked on every request. Which users may open it is `authorize()` (see [Authorization](#authorization)). With the config value off, the page and image routes aren't registered, so their URLs return a 404. With `enabled()` or `authorize()` off, they return a 403.

## Types and categories

An entry's `type` says what kind of change it is, its optional `category` where it happened. Both come from the config, so a project can add its own:

```php
// config/filament-changelog.php
'types' => [
    'new' => ['color' => 'success', 'icon' => 'heroicon-m-plus-circle'],
    'improved' => ['color' => 'info', 'icon' => 'heroicon-m-arrow-trending-up'],
    'fixed' => ['color' => 'gray', 'icon' => 'heroicon-m-wrench-screwdriver'],
    'security' => ['color' => 'danger', 'label' => 'Beveiliging'],
],

'categories' => [
    'cms' => [],
    'website' => [],
    'emails' => ['label' => 'E-mails'],
],
```

- `color` is a Filament color, used for the type's icon on the timeline and its badge in the widget. Categories are gray unless you set one.
- Labels come from `label` (a string or translation key) when set, else from the language files (`types.<key>` and `categories.<key>`), else from the key.
- The order of the types is the order of entries on the same date and time.
- `changelog:validate` reports entries with a type or category that isn't in the config.
- `php artisan about --only=filament_changelog` lists the types and categories the app uses, with their labels. The Boost guideline lists them too, as they were when the guidelines were last generated.

## Scopes

Scopes decide who sees an entry, e.g. when an app has an admin panel and a panel for its branches. List them in the config:

```php
// config/filament-changelog.php
'scopes' => ['admin', 'branches'],
```

Give an entry one or more with `scope` (see [Entries](entries.md)), and tell each panel which scopes it shows:

```php
// Admin panel: every entry
FilamentChangelogPlugin::make(),

// Branches panel: entries for branches, and entries without a scope
FilamentChangelogPlugin::make()->scope('branches'),

// Or decide per request, e.g. by permission. Null shows every entry.
FilamentChangelogPlugin::make()
    ->scope(fn (): array => auth()->user()->can('manage branch') ? ['branches', 'managers'] : ['branches']),
```

- Entries without a scope show everywhere, so a change only admins see needs `scope: admin`.
- The page, its filters, the unread dot and the widget only use the entries the panel shows.
- Scopes are never shown to users. To show where a change happened, use a category.
- `changelog:validate` reports entries with a scope that isn't in the config.

## Unread entries

The topbar button and the user menu item show a dot when entries were added since the user last opened the page. On the page, those entries are marked too. Opening the page clears the dot.

The moment a user last opened the page is kept in the browser's localStorage, under `filament-changelog.last-opened.<hash of the user>`, so nothing is stored on the server. It's per browser: on another device, or after clearing browser data, the dot comes back. To see the dot again while testing, remove that key in the browser's dev tools.

```php
// config/filament-changelog.php
'unread' => [
    'enabled' => true,
    'initial_days' => 30,
],
```

Users who never opened the page see the entries of the last `initial_days` days as new.

## Dashboard widget

`->dashboardWidget()` adds a widget with the five newest entries and a link to the page. See [Dashboard widget](dashboard-widget.md) to place it yourself, or to change its position, width and number of entries.

## Authorization

By default every user of the panel can open the page. Set a gate ability in the config to restrict it:

```php
'permission' => 'view changelog',
```

Or authorize per panel with a closure, which takes precedence over the config permission:

```php
FilamentChangelogPlugin::make()
    ->authorize(fn (): bool => auth()->user()->can('view changelog')),
```

## Caching

Parsed entries are cached until a file in the changelog folder changes, so editing or adding an entry shows up right away. Set `cache` to `false` in the config to parse the entries on every request.

## Creating entries

`php artisan changelog:make "Schedule pages"` creates an entry file from a template, with today's date. See [Entries](entries.md#creating-an-entry).

## Validating entries

Check every entry against the [entry format](entries.md):

```bash
php artisan changelog:validate
```

The command lists errors and warnings per file and exits with a non-zero code when an entry is invalid, so it can run in CI. Invalid entries never break the page: they're left out and logged as a warning.

## Releasing entries

When changes go live some time after they're written, write entries with `date: unreleased` and date them on release with `php artisan changelog:release`. See [Releasing](releasing.md) for the setups.
