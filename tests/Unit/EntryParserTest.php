<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->directory = changelogDirectory();
});

afterEach(function () {
    File::deleteDirectory($this->directory);
});

it('parses a dated entry', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', <<<'YAML'
        title: "Schedule pages"
        date: 2026-10-22 14:30
        type: new
        version: v1.2.0
        highlight: true
        refs: [ELX-1, "#12"]
        YAML);

    $result = parseEntry($this->directory, '2026-10-22-schedule-pages.md');

    expect($result->errors)->toBe([])
        ->and($result->entry->title)->toBe('Schedule pages')
        ->and($result->entry->date->format('Y-m-d H:i'))->toBe('2026-10-22 14:30')
        ->and($result->entry->type)->toBe('new')
        ->and($result->entry->version)->toBe('v1.2.0')
        ->and($result->entry->highlight)->toBeTrue()
        ->and($result->entry->refs)->toBe(['ELX-1', '#12'])
        ->and($result->entry->isReleased())->toBeTrue();
});

it('parses an unreleased entry named without a date', function (string $date) {
    writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: {$date}\ntype: new");

    $result = parseEntry($this->directory, 'schedule-pages.md');

    expect($result->errors)->toBe([])
        ->and($result->entry->date)->toBeNull()
        ->and($result->entry->isReleased())->toBeFalse();
})->with(['unreleased', '"unreleased"']);

it('rejects an unreleased entry with a date in the file name', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");

    $result = parseEntry($this->directory, '2026-10-22-schedule-pages.md');

    expect($result->entry)->toBeNull()
        ->and($result->errors[0])->toContain('unreleased entry is named slug.md');
});

it('rejects a file name date that differs from the entry date', function () {
    writeEntry($this->directory, '2026-10-21-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new");

    $result = parseEntry($this->directory, '2026-10-21-schedule-pages.md');

    expect($result->entry)->toBeNull()
        ->and($result->errors[0])->toContain("doesn't match");
});

it('rejects a date without a time', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22\ntype: new");

    $result = parseEntry($this->directory, '2026-10-22-schedule-pages.md');

    expect($result->entry)->toBeNull()
        ->and($result->errors[0])->toContain('`date` must be YYYY-MM-DD HH:MM');
});

it('rejects a missing title and an unknown type', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "date: 2026-10-22 14:30\ntype: added");

    $result = parseEntry($this->directory, '2026-10-22-schedule-pages.md');

    expect($result->entry)->toBeNull()
        ->and($result->errors)->toContain('`title` is required.', '`type` must be one of: new, improved, fixed.');
});

it('rejects an empty body', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new", '');

    expect(parseEntry($this->directory, '2026-10-22-schedule-pages.md')->errors)->toBe(['The body is empty.']);
});

it('rejects the placeholder text', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new", 'Replace this text.');

    expect(parseEntry($this->directory, '2026-10-22-schedule-pages.md')->errors)->toBe(['The body still contains the placeholder text.']);
});

it('reads one or more categories', function (string $category, array $expected) {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new\ncategory: {$category}");

    expect(parseEntry($this->directory, '2026-10-22-schedule-pages.md')->entry->categories)->toBe($expected);
})->with([
    'one' => ['website', ['website']],
    'a list' => ['[cms, website]', ['cms', 'website']],
]);

it('rejects an unknown category', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new\ncategory: [cms, app]");

    expect(parseEntry($this->directory, '2026-10-22-schedule-pages.md')->errors[0])->toContain('one or more of: cms, website. Unknown: app.');
});

it('takes the types and categories from the config', function () {
    config([
        'filament-changelog.types' => ['security' => ['color' => 'danger']],
        'filament-changelog.categories' => ['app' => ['label' => 'Mobile app']],
    ]);

    writeEntry($this->directory, '2026-10-22-safer-login.md', "title: \"Safer login\"\ndate: 2026-10-22 14:30\ntype: security\ncategory: app");
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new");

    $entry = parseEntry($this->directory, '2026-10-22-safer-login.md')->entry;

    expect($entry->typeTerm())->toBe(['label' => 'Security', 'color' => 'danger', 'icon' => null])
        ->and($entry->categoryTerms()[0]['label'])->toBe('Mobile app')
        ->and(parseEntry($this->directory, '2026-10-22-schedule-pages.md')->errors[0])->toBe('`type` must be one of: security.');
});
