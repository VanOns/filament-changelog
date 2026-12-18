# Panel

Register the plugin in your panel provider:

```php
use VanOns\FilamentChangelog\FilamentChangelogPlugin;

$panel->plugins([
    FilamentChangelogPlugin::make(),
]);
```

This adds a **What's new** page to the panel, at `/<panel path>/changelog`, and a button to it left of the user menu. The path is fixed, so links to an entry (`/admin/changelog#paginas-inplannen`) keep working in every project. The button shows a dot when there are entries the user hasn't seen yet, see [Unread entries](unread-entries.md). The page lists the entries newest first, grouped by release when entries have a `version`, and by day otherwise. On wide screens, the group's date or version stays in view on the left while scrolling. Highlighted entries stand out, and entries added since the user's previous visit are marked. A search field in the header finds entries whose title, text or version contain every word you type, in any order; case, accents and punctuation don't matter. Next to it are a category filter, when entries have categories, and a type filter, when entries use more than one type. Entries without a category only show when no category is selected. The page shows 50 entries, with a **Show more** button for the rest.

## Options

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

The page title and labels come from the language files (`What's new` / `Wat is er nieuw`). Publish them to change the wording, see [Installation](../installation.md#customizing-the-language-files).

## Turning it off

Set `CHANGELOG_ENABLED=false` in the `.env` (config [`enabled`](../configuration.md#enabled)) to turn the changelog off in every panel: no page, topbar button, user menu item or widget. To turn it off in one panel, or per tenant, use the plugin's `enabled()` method; a closure is checked on every request. Which users may open it is `authorize()` (see [Authorization](authorization.md)). With the config value off, the page and image routes aren't registered, so their URLs return a 404. With `enabled()` or `authorize()` off, they return a 403.

## Creating entries

`php artisan changelog:make "Schedule pages"` creates an entry file from a template, with today's date. See [Entries](entries.md#creating-an-entry).

## Validating entries

Check every entry against the [entry format](entries.md):

```bash
php artisan changelog:validate
```

The command lists errors and warnings per file and exits with a non-zero code when an entry is invalid, so it can run in CI. Invalid entries never break the page: they're left out and logged as a warning.

## Caching

Parsed entries are cached until a file in the changelog folder changes, so editing or adding an entry shows up right away. See [Cache](../configuration.md#cache) to turn this off.
