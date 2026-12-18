# Authorization

By default every user of the panel can open the page. Set a gate ability in the [config](../configuration.md#permission) to restrict it:

```php
'permission' => 'view changelog',
```

Or authorize per panel with a closure, which takes precedence over the config permission:

```php
FilamentChangelogPlugin::make()
    ->authorize(fn (): bool => auth()->user()->can('view changelog')),
```
