# Scopes

Scopes decide who sees an entry, e.g. when an app has an admin panel and a panel for its branches. List them in the [config](../configuration.md#scopes):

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
