<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->directory = changelogDirectory();
});

afterEach(function () {
    File::deleteDirectory($this->directory);
});

it('shows the type as an icon and the categories at the bottom of the card', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new\ncategory: [cms, website]");

    $html = view('filament-changelog::partials.entry', [
        'entry' => parseEntry($this->directory, '2026-10-22-schedule-pages.md')->entry,
        'trackUnread' => false,
        'imageUrls' => [],
        'showDate' => false,
    ])->render();

    expect($html)->not->toContain('fcl-entry-meta', 'fcl-entry-item-dated')
        ->and($html)->toContain('--fcl-type: var(--success-500)', '--fcl-type-text: var(--success-600)')
        ->and(Str::between($html, 'fcl-entry-dot-icon', '</span>'))->toContain('x-tooltip', 'New', 'fcl-entry-dot-svg')
        ->and(Str::after($html, 'fcl-entry-categories'))->toContain('CMS', 'Website');
});

it('shows a filter only when there is something to choose', function () {
    $html = view('filament-changelog::filters', [
        'types' => ['new' => 'New', 'fixed' => 'Fixed'],
        'categories' => [],
    ])->render();

    expect($html)->toContain('wire:model.live="filterType"', 'All types')
        ->not->toContain('filterCategory');

    $html = view('filament-changelog::filters', [
        'types' => ['new' => 'New'],
        'categories' => ['website' => 'Website'],
    ])->render();

    expect($html)->toContain('wire:model.live="filterCategory"', '<option value="website">Website</option>')
        ->not->toContain('filterType');
});

it('shows one image full width, more in a strip with arrows and dots, all with a lightbox', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new");
    $entry = parseEntry($this->directory, '2026-10-22-schedule-pages.md')->entry;
    $render = fn (array $imageUrls): string => view('filament-changelog::partials.entry', [
        'entry' => $entry,
        'trackUnread' => false,
        'imageUrls' => $imageUrls,
        'showDate' => false,
    ])->render();

    expect($render(['/changelog/images/list.webp']))
        ->toContain('href="/changelog/images/list.webp" target="_blank"', 'alt="Schedule pages"', 'fcl-lightbox')
        ->not->toContain('fcl-entry-gallery', 'fcl-strip-arrow', 'fcl-gallery-dot', 'fcl-lightbox-prev');

    expect($html = $render(['/changelog/images/list.webp', '/changelog/images/edit.webp']))
        ->toContain('fcl-entry-gallery', 'href="/changelog/images/edit.webp" target="_blank"', 'alt="Schedule pages (1 of 2)"', 'alt="Schedule pages (2 of 2)"')
        ->toContain('fcl-strip-arrow-prev', 'fcl-strip-arrow-next', 'fcl-lightbox-prev', 'fcl-lightbox-next', 'fcl-lightbox-counter', 'aria-label="Next image"', 'aria-label="Close"')
        ->and(substr_count($html, 'class="fcl-gallery-dot"'))->toBe(2)
        ->and(substr_count($html, 'class="fcl-lightbox-image"'))->toBe(2)
        ->and(Str::of($html)->after('class="fcl-lightbox-image"')->before('>')->toString())->toContain('loading="lazy"');
});

it('shows a button to the linked screen', function () {
    writeEntry($this->directory, '2026-10-22-a.md', "title: \"A\"\ndate: 2026-10-22 14:30\ntype: new\nlink: /admin/pages");
    writeEntry($this->directory, '2026-10-22-b.md', "title: \"B\"\ndate: 2026-10-22 14:30\ntype: new\nlink: https://example.com/help");
    writeEntry($this->directory, '2026-10-22-c.md', "title: \"C\"\ndate: 2026-10-22 14:30\ntype: new");
    $render = fn (string $file): string => view('filament-changelog::partials.entry', [
        'entry' => parseEntry($this->directory, $file)->entry,
        'trackUnread' => false,
        'imageUrls' => [],
        'showDate' => false,
    ])->render();

    expect($render('2026-10-22-a.md'))->toContain('fcl-entry-link', 'href="/admin/pages"', 'View')->not->toContain('target="_blank"')
        ->and($render('2026-10-22-b.md'))->toContain('href="https://example.com/help"', 'target="_blank"')
        ->and($render('2026-10-22-c.md'))->not->toContain('fcl-entry-link');
});
