# Configuration

Publish the configuration file to change any of the options below:

```bash
php artisan vendor:publish --tag=filament-changelog-config
```

## Enabled

`enabled`, or `CHANGELOG_ENABLED` in your `.env` file, turns the changelog on or off in every panel: the page, the topbar button, the user menu item and the widget. Per panel, use the plugin's `enabled()` method instead, see [Turning it off](usage/panel.md#turning-it-off).

## Path

`path` is the folder that holds the changelog entries: one Markdown file per entry, with screenshots in an `images` subfolder. It is `resource_path('changelog')` by default, see [Entries](usage/entries.md).

## Cache

Parsed entries are cached until a file in the folder changes. Set `cache` to `false` to parse the entries on every request.

## Types

`types` lists the values an entry's `type` can have, in the order entries of the same moment are listed. `color` is a Filament color, `icon` a Blade icon and `label` an optional string or translation key:

```php
'types' => [
    'new' => ['color' => 'success', 'icon' => 'heroicon-m-plus-circle'],
    'improved' => ['color' => 'info', 'icon' => 'heroicon-m-arrow-trending-up'],
    'fixed' => ['color' => 'gray', 'icon' => 'heroicon-m-wrench-screwdriver'],
],
```

See [Types and categories](usage/types-and-categories.md).

## Categories

`categories` lists where a change happened. An entry's optional `category` takes one or more of these:

```php
'categories' => [
    'cms' => [],
    'website' => [],
],
```

See [Types and categories](usage/types-and-categories.md).

## Scopes

`scopes` lists who an entry can be for, never shown to users. A panel picks the scopes it shows with the plugin's `scope()` method; entries without a scope show everywhere, and panels without `scope()` show every entry:

```php
'scopes' => ['admin', 'branches'],
```

See [Scopes](usage/scopes.md).

## Unreleased entries

Entries with `date: unreleased` get their date from `php artisan changelog:release` when they go live. Until then they're shown as **Not live yet** outside production, and hidden in production. Set `show_unreleased`, or `CHANGELOG_SHOW_UNRELEASED` in your `.env` file, to change this. See [Releasing](usage/releasing.md).

## Permission

`permission` is the gate ability a user needs to open the changelog. `null` allows every user of the panel. A closure set with the plugin's `authorize()` method takes precedence. See [Authorization](usage/authorization.md).

```php
'permission' => 'view changelog',
```

## Unread

A dot on the topbar button shows there are entries the user hasn't seen. Users who never opened the page see the entries of the last `initial_days` days as new:

```php
'unread' => [
    'enabled' => true,
    'initial_days' => 30,
],
```

See [Unread entries](usage/unread-entries.md).
