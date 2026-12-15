<?php

namespace VanOns\FilamentChangelog\Widgets;

use Filament\Widgets\Widget;
use VanOns\FilamentChangelog\Changelog;
use VanOns\FilamentChangelog\Pages\ChangelogPage;

/**
 * Dashboard widget with the newest entries and a link to the changelog page.
 */
class LatestChangesWidget extends Widget
{
    protected string $view = 'filament-changelog::widgets.latest-changes';

    protected static ?int $sort = 10;

    protected int $limit = 5;

    /**
     * Visible to the users who can open the changelog page.
     */
    public static function canView(): bool
    {
        return ChangelogPage::canAccess();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'entries' => app(Changelog::class)->latest($this->limit),
            'url' => ChangelogPage::getUrl(),
            'icon' => ChangelogPage::getNavigationIcon(),
        ];
    }
}
