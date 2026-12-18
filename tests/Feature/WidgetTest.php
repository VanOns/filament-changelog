<?php

use Filament\Facades\Filament;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use VanOns\FilamentChangelog\Widgets\LatestChangesWidget;

beforeEach(function () {
    $this->directory = changelogDirectory();

    foreach (range(1, 6) as $day) {
        writeEntry($this->directory, "2026-10-0{$day}-change-{$day}.md", "title: \"Change {$day}\"\ndate: 2026-10-0{$day} 10:00\ntype: new");
    }

    actingAsUser();
    Filament::setCurrentPanel('admin');
});

afterEach(function () {
    File::deleteDirectory($this->directory);
});

it('lists the five newest entries with a link to the page', function () {
    Livewire::test(LatestChangesWidget::class)
        ->assertSeeInOrder(['Change 6', 'Change 5', 'Change 4', 'Change 3', 'Change 2'])
        ->assertDontSee('Change 1')
        ->assertSee('/admin/changelog#2026-10-06-change-6', false);
});

it('is only visible to users who can open the changelog', function () {
    expect(LatestChangesWidget::canView())->toBeTrue();

    filament()->getPanel('admin')->getPlugin('filament-changelog')->authorize(fn (): bool => false);

    expect(LatestChangesWidget::canView())->toBeFalse();
});
