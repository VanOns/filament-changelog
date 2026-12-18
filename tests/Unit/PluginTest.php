<?php

use VanOns\FilamentChangelog\FilamentChangelogPlugin;
use VanOns\FilamentChangelog\Pages\ChangelogPage;

it('is enabled by default', function () {
    expect(FilamentChangelogPlugin::make()->isEnabled())->toBeTrue()
        ->and(ChangelogPage::canAccess())->toBeTrue();
});

it('can be turned off per panel, with a boolean or a closure', function (bool | Closure $condition, bool $expected) {
    expect(FilamentChangelogPlugin::make()->enabled($condition)->isEnabled())->toBe($expected);
})->with([
    'false' => [false, false],
    'true' => [true, true],
    'closure returning false' => [fn () => fn (): bool => false, false],
    'closure returning true' => [fn () => fn (): bool => true, true],
]);

it('is turned off everywhere by the config, whatever the plugin says', function () {
    config(['filament-changelog.enabled' => false]);

    expect(FilamentChangelogPlugin::make()->enabled()->isEnabled())->toBeFalse()
        ->and(ChangelogPage::canAccess())->toBeFalse();
});

it('registers the page and image route only when the config turns it on', function (bool $enabled) {
    config(['filament-changelog.enabled' => $enabled]);

    $panel = Filament\Panel::make()->id('off');
    FilamentChangelogPlugin::make()->register($panel);

    expect($panel->getPages())->toBe($enabled ? [ChangelogPage::class] : [])
        ->and($panel->getAuthenticatedRoutes())->toHaveCount($enabled ? 1 : 0);
})->with(['on' => [true], 'off' => [false]]);
