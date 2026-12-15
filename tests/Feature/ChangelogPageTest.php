<?php

use Filament\Facades\Filament;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use VanOns\FilamentChangelog\FilamentChangelogPlugin;
use VanOns\FilamentChangelog\Pages\ChangelogPage;

beforeEach(function () {
    $this->directory = changelogDirectory();

    writeEntry($this->directory, '2026-09-01-export-orders.md', "title: \"Export orders\"\ndate: 2026-09-01 10:00\ntype: improved\ncategory: cms", 'You can now export orders to a spreadsheet.');
    writeEntry($this->directory, '2026-10-01-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-01 10:00\ntype: new\ncategory: website", 'You can now publish a page at a later moment.');

    actingAsUser();
    Filament::setCurrentPanel('admin');
});

afterEach(function () {
    File::deleteDirectory($this->directory);
});

function plugin(): FilamentChangelogPlugin
{
    return filament()->getPanel('admin')->getPlugin('filament-changelog');
}

it('shows the entries, newest first', function () {
    $this->get('/admin/changelog')
        ->assertOk()
        ->assertSeeInOrder(['Schedule pages', 'Export orders']);
});

it('shows a message when there are no entries', function () {
    File::cleanDirectory($this->directory);

    Livewire::test(ChangelogPage::class)
        ->assertSee('New features and improvements will show up here.')
        ->assertDontSee('Schedule pages');
});

it('narrows the entries with the search and filters', function (string $property, string $value) {
    Livewire::test(ChangelogPage::class)
        ->set($property, $value)
        ->assertSee('Schedule pages')
        ->assertDontSee('Export orders');
})->with([
    'search' => ['search', 'publish later'],
    'type' => ['filterType', 'new'],
    'category' => ['filterCategory', 'website'],
]);

it('says when nothing matches, and clears the search and filters', function () {
    Livewire::test(ChangelogPage::class)
        ->set('search', 'invoices')
        ->set('filterType', 'new')
        ->assertSee('No updates found for “invoices”.')
        ->assertSee('Clear filters')
        ->assertDontSee('Schedule pages')
        ->call('clearFilters')
        ->assertSet('search', '')
        ->assertSet('filterType', '')
        ->assertSee('Schedule pages')
        ->assertSee('Export orders');
});

it('shows more entries on request, and starts over after a new search', function () {
    foreach (range(1, 55) as $day) {
        $date = now()->subDays($day + 100)->format('Y-m-d');
        writeEntry($this->directory, "{$date}-fix-{$day}.md", "title: \"Fix {$day}\"\ndate: {$date} 09:00\ntype: fixed");
    }

    Livewire::test(ChangelogPage::class)
        ->assertSee('Show more')
        ->assertDontSee('Fix 55')
        ->call('showMore')
        ->assertSet('visible', 100)
        ->assertSee('Fix 55')
        ->assertDontSee('Show more')
        ->set('search', 'fix')
        ->assertSet('visible', 50);
});

it('refuses users without the configured permission', function () {
    config(['filament-changelog.permission' => 'view changelog']);
    Gate::define('view changelog', fn ($user): bool => $user->id === 2);

    $this->get('/admin/changelog')->assertForbidden();

    actingAsUser(2);

    $this->get('/admin/changelog')->assertOk();
});

it('lets the authorize closure take precedence over the permission', function () {
    config(['filament-changelog.permission' => 'view changelog']);
    Gate::define('view changelog', fn (): bool => false);
    plugin()->authorize(fn (): bool => true);

    $this->get('/admin/changelog')->assertOk();

    plugin()->authorize(fn (): bool => false);

    $this->get('/admin/changelog')->assertForbidden();
});

it('shows the topbar button unless it is turned off, also with a closure', function () {
    $this->get('/admin/changelog')->assertSee('fcl-topbar-btn', false);

    plugin()->topbarButton(fn (): bool => false);

    $this->get('/admin/changelog')->assertDontSee('fcl-topbar-btn', false);
});

it('hides the user menu item when a closure says so', function () {
    plugin()->userMenuItem(fn (): bool => false);

    expect(plugin()->hasUserMenuItem())->toBeFalse();

    plugin()->userMenuItem(fn (): bool => true);

    expect(plugin()->hasUserMenuItem())->toBeTrue();
});
