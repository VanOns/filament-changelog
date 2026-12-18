# Types and categories

An entry's `type` says what kind of change it is, its optional `category` where it happened. Both come from the [config](../configuration.md#types), so a project can add its own:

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
