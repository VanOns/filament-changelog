# Dashboard widget

The latest changes widget shows the five newest entries on the dashboard, each linking to the entry on the changelog page, with a **View all** link to the page. Users who can't open the changelog don't see it. Outside production, unreleased entries show as **Not live yet**.

With the package's Boost skill installed, `/changelog setup widget` in Claude Code adds it to your dashboard and asks where.

## Adding it

```php
FilamentChangelogPlugin::make()
    ->dashboardWidget(),
```

The widget is added to the panel's widgets, so Filament's dashboard shows it after the account and info widgets, at half width. With several panels, call it on each panel that should show it.

## Custom dashboard

A dashboard page that overrides `getWidgets()` only shows the widgets it returns. Add the widget there instead of calling `->dashboardWidget()`:

```php
use VanOns\FilamentChangelog\Widgets\LatestChangesWidget;

public function getWidgets(): array
{
    return [
        // ...
        LatestChangesWidget::class,
    ];
}
```

## Position, width and number of entries

Extend the widget:

```php
namespace App\Filament\Widgets;

use VanOns\FilamentChangelog\Widgets\LatestChangesWidget;

class LatestChanges extends LatestChangesWidget
{
    // Lower comes first. Filament's account widget is -3, the info widget -2.
    protected static ?int $sort = -10;

    // 1 is half width on the default dashboard, 'full' is the full width.
    protected int | string | array $columnSpan = 'full';

    protected int $limit = 3;
}
```

A panel with `discoverWidgets()` on `app/Filament/Widgets` picks it up by itself. Otherwise register it with `$panel->widgets([...])`, or in your dashboard's `getWidgets()`. Don't also call `->dashboardWidget()`, or the widget shows twice.
