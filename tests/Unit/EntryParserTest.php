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

it('reads one or more scopes, configured as a list or as keys', function (array $scopes) {
    config(['filament-changelog.scopes' => $scopes]);

    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new\nscope: [admin, branches]");
    writeEntry($this->directory, '2026-10-22-safer-login.md', "title: \"Safer login\"\ndate: 2026-10-22 14:30\ntype: new\nscope: managers");

    expect(parseEntry($this->directory, '2026-10-22-schedule-pages.md')->entry->scopes)->toBe(['admin', 'branches'])
        ->and(parseEntry($this->directory, '2026-10-22-safer-login.md')->errors[0])->toContain('one or more of: admin, branches. Unknown: managers.');
})->with([
    'a list' => [['admin', 'branches']],
    'keys' => [['admin' => [], 'branches' => []]],
]);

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

it('reads one or more images', function (string $image, array $expected) {
    File::ensureDirectoryExists($this->directory . '/images');
    touch($this->directory . '/images/list.webp');
    touch($this->directory . '/images/edit.png');

    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new\nimage: {$image}");

    expect(parseEntry($this->directory, '2026-10-22-schedule-pages.md')->entry->images)->toBe($expected);
})->with([
    'one' => ['images/list.webp', ['images/list.webp']],
    'a list' => ['[images/list.webp, images/edit.png]', ['images/list.webp', 'images/edit.png']],
]);

it('rejects a missing image or one outside the images folder', function () {
    File::ensureDirectoryExists($this->directory . '/images');
    touch($this->directory . '/images/list.webp');

    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new\nimage: [images/list.webp, images/missing.webp, ../secret.png]");

    expect(parseEntry($this->directory, '2026-10-22-schedule-pages.md')->errors)->toBe([
        'Image not found: images/missing.webp.',
        '`image` must be a PNG, JPG, GIF, WebP or AVIF file in images/, e.g. images/name.webp.',
    ]);
});

it('accepts a link to a Filament page or resource, a path or a URL', function (string $link, bool $valid) {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new\nlink: {$link}");

    $result = parseEntry($this->directory, '2026-10-22-schedule-pages.md');

    expect($result->entry !== null)->toBe($valid);
})->with([
    'page class' => ['Filament\\Pages\\Dashboard', true],
    'path' => ['/admin/pages', true],
    'url' => ['https://example.com/help', true],
    'protocol-relative' => ['//evil.example.com', false],
    'backslash after the slash' => ['/\\evil.example.com', false],
    'javascript' => ['"javascript:alert(1)"', false],
    'other class' => ['Illuminate\\Support\\Str', false],
    'unknown' => ['pages', false],
]);

it('resolves the link to a URL', function () {
    writeEntry($this->directory, '2026-10-22-a.md', "title: \"A\"\ndate: 2026-10-22 14:30\ntype: new\nlink: /admin/pages");
    writeEntry($this->directory, '2026-10-22-b.md', "title: \"B\"\ndate: 2026-10-22 14:30\ntype: new\nlink: https://example.com/help");
    writeEntry($this->directory, '2026-10-22-c.md', "title: \"C\"\ndate: 2026-10-22 14:30\ntype: new\nlink: Filament\\Pages\\Dashboard");

    $a = parseEntry($this->directory, '2026-10-22-a.md')->entry;
    $b = parseEntry($this->directory, '2026-10-22-b.md')->entry;
    $c = parseEntry($this->directory, '2026-10-22-c.md')->entry;

    expect($a->linkUrl())->toBe('/admin/pages')->and($a->linkIsExternal())->toBeFalse()
        ->and($b->linkUrl())->toBe('https://example.com/help')->and($b->linkIsExternal())->toBeTrue()
        ->and($c->linkUrl())->toBeNull();
});

it('has no link URL when the linked class no longer exists', function () {
    $entry = new VanOns\FilamentChangelog\Entry(file: 'a.md', title: 'A', date: null, type: 'new', body: 'Text.', link: 'App\\Filament\\Resources\\RenamedResource');

    expect($entry->linkUrl())->toBeNull();
});

it('reads a file with a byte order mark or spaces after the frontmatter dashes', function (string $contents) {
    file_put_contents($this->directory . '/2026-10-22-bom.md', $contents);

    expect(parseEntry($this->directory, '2026-10-22-bom.md')->errors)->toBe([]);
})->with([
    'byte order mark' => ["\u{FEFF}---\ntitle: \"Bom\"\ndate: 2026-10-22 14:30\ntype: new\n---\nText.\n"],
    'spaces after the dashes' => ["--- \ntitle: \"Bom\"\ndate: 2026-10-22 14:30\ntype: new\n---  \nText.\n"],
]);

it('warns about a date in the future', function () {
    $this->travelTo('2026-10-22 12:00:00');

    writeEntry($this->directory, '2026-11-01-later.md', "title: \"Later\"\ndate: 2026-11-01 09:00\ntype: new");

    $result = parseEntry($this->directory, '2026-11-01-later.md');

    expect($result->entry)->not->toBeNull()
        ->and($result->warnings)->toBe(['The date is in the future: the entry shows from 2026-11-01 09:00.']);
});

it('warns about HTML in the body, but not about autolinks', function (string $body, bool $warns) {
    writeEntry($this->directory, '2026-10-22-links.md', "title: \"Links\"\ndate: 2026-10-22 14:30\ntype: new", $body);

    expect(in_array('The body contains HTML, which is stripped.', parseEntry($this->directory, '2026-10-22-links.md')->warnings, true))->toBe($warns);
})->with([
    'tag' => ['Now <b>bold</b>.', true],
    'self-closing tag' => ['A break<br/>here.', true],
    'URL autolink' => ['See <https://example.com/help?page=1>.', false],
    'email autolink' => ['Mail <support@example.com>.', false],
    'mailto autolink' => ['Mail <mailto:support@example.com>.', false],
    'code span' => ['Type `<b>` for bold.', false],
    'code block' => ["Like this:\n\n```\n<b>bold</b>\n```", false],
    'tag after a code span' => ['Type `x` and <b>this</b>.', true],
]);

it('warns about HTML in the title, which shows as text', function () {
    writeEntry($this->directory, '2026-10-22-bold.md', "title: \"Opmaak <b>test</b>\"\ndate: 2026-10-22 14:30\ntype: new");

    expect(parseEntry($this->directory, '2026-10-22-bold.md')->warnings)->toBe(['The title contains HTML, which shows as text.']);
});

it('shows an unsafe link as plain text and warns about it', function (string $body, string $html) {
    writeEntry($this->directory, '2026-10-22-unsafe.md', "title: \"Unsafe\"\ndate: 2026-10-22 14:30\ntype: new", $body);

    $result = parseEntry($this->directory, '2026-10-22-unsafe.md');

    expect($result->warnings)->toBe(['The body contains a link with an unsafe URL, like javascript:, which shows as text.'])
        ->and($result->entry?->html()->toHtml())->toBe($html);
})->with([
    'javascript' => ['Click [here](javascript:alert(1)) now.', "<p>Click here now.</p>\n"],
    'data' => ['See [**this**](data:text/html,hi).', "<p>See <strong>this</strong>.</p>\n"],
]);

it('keeps safe links', function () {
    writeEntry($this->directory, '2026-10-22-safe.md', "title: \"Safe\"\ndate: 2026-10-22 14:30\ntype: new", 'See [help](https://example.com) or [pages](/admin/pages).');

    $result = parseEntry($this->directory, '2026-10-22-safe.md');

    expect($result->warnings)->toBe([])
        ->and($result->entry?->html()->toHtml())->toBe("<p>See <a href=\"https://example.com\">help</a> or <a href=\"/admin/pages\">pages</a>.</p>\n");
});

it('leaves out an image with an unsafe URL and warns about it', function () {
    writeEntry($this->directory, '2026-10-22-unsafe-image.md', "title: \"Unsafe image\"\ndate: 2026-10-22 14:30\ntype: new", 'Look ![here](javascript:alert(1)) now.');

    $result = parseEntry($this->directory, '2026-10-22-unsafe-image.md');

    expect($result->warnings)->toBe(['The body contains an image with an unsafe URL, like javascript:, which is left out.'])
        ->and($result->entry?->html()->toHtml())->toBe("<p>Look  now.</p>\n");
});
