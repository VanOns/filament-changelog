<?php

namespace VanOns\FilamentChangelog\Widgets;

use Filament\Widgets\Widget;
use VanOns\FilamentChangelog\Changelog;
use VanOns\FilamentChangelog\Pages\ChangelogPage;

class LatestChangesWidget extends Widget
{
    protected string $view = 'filament-changelog::widgets.latest-changes';

    protected static ?int $sort = 10;

    protected int $limit = 5;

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
