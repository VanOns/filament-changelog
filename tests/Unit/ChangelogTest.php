<?php

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\File;
use VanOns\FilamentChangelog\Changelog;
use VanOns\FilamentChangelog\Entry;
use VanOns\FilamentChangelog\FilamentChangelogPlugin;
use VanOns\FilamentChangelog\Pages\ChangelogPage;

beforeEach(function () {
    $this->directory = changelogDirectory();

    writeEntry($this->directory, '2026-09-01-old.md', "title: \"Old\"\ndate: 2026-09-01 10:00\ntype: fixed");
    writeEntry($this->directory, '2026-10-01-new.md', "title: \"New\"\ndate: 2026-10-01 10:00\ntype: new\nversion: v2.0.0\ncategory: [cms, website]");
    writeEntry($this->directory, 'soon.md', "title: \"Soon\"\ndate: unreleased\ntype: new\ncategory: website", 'You can now search the website.');
    writeEntry($this->directory, '2026-10-02-broken.md', "date: 2026-10-02 10:00\ntype: new");
});

afterEach(function () {
    File::deleteDirectory($this->directory);
});

function entryFiles(): array
{
    return array_map(fn (Entry $entry): string => $entry->file, app(Changelog::class)->entries());
}

it('lists unreleased entries first, then the newest, without invalid entries', function () {
    config(['filament-changelog.show_unreleased' => true]);

    expect(entryFiles())->toBe(['soon.md', '2026-10-01-new.md', '2026-09-01-old.md']);
});

it('hides unreleased entries when show_unreleased is off', function () {
    config(['filament-changelog.show_unreleased' => false]);

    expect(entryFiles())->toBe(['2026-10-01-new.md', '2026-09-01-old.md']);
});

it('groups unreleased entries, versions and months', function () {
    config(['filament-changelog.show_unreleased' => true]);

    $groups = app(Changelog::class)->groups();

    expect(array_column($groups, 'label'))->toBe(['Not live yet', 'v2.0.0', '1 September 2026'])
        ->and(array_column($groups, 'description'))->toBe([null, 'Released on 1 October 2026', null])
        ->and(array_column($groups, 'dated'))->toBe([false, true, false]);
});

it('puts entries of the same day in one group', function () {
    writeEntry($this->directory, '2026-09-01-also-old.md', "title: \"Also old\"\ndate: 2026-09-01 16:45\ntype: new");
    writeEntry($this->directory, '2026-08-31-older.md', "title: \"Older\"\ndate: 2026-08-31 10:00\ntype: new");

    config(['filament-changelog.show_unreleased' => false]);

    $groups = app(Changelog::class)->groups();

    expect(array_column($groups, 'label'))->toBe(['v2.0.0', '1 September 2026', '31 August 2026'])
        ->and(array_map(fn (array $group): int => count($group['entries']), $groups))->toBe([1, 2, 1]);
});

it('lists entries of one moment in the order of the configured types', function () {
    writeEntry($this->directory, '2026-09-01-also-old.md', "title: \"Also old\"\ndate: 2026-09-01 10:00\ntype: new");

    config(['filament-changelog.show_unreleased' => false]);

    expect(entryFiles())->toBe(['2026-10-01-new.md', '2026-09-01-also-old.md', '2026-09-01-old.md']);

    config(['filament-changelog.types' => ['fixed' => [], 'new' => [], 'improved' => []]]);
    app()->forgetScopedInstances();

    expect(entryFiles())->toBe(['2026-10-01-new.md', '2026-09-01-old.md', '2026-09-01-also-old.md']);
});

it('filters on search, type and category', function () {
    config(['filament-changelog.show_unreleased' => true]);

    $files = fn (array $entries): array => array_map(fn (Entry $entry): string => $entry->file, $entries);
    $changelog = app(Changelog::class);

    expect($files($changelog->filter(category: 'website')))->toBe(['soon.md', '2026-10-01-new.md'])
        ->and($files($changelog->filter(category: 'cms')))->toBe(['2026-10-01-new.md'])
        ->and($files($changelog->filter(type: 'fixed')))->toBe(['2026-09-01-old.md'])
        ->and($files($changelog->filter(search: 'SEARCH the website', category: 'website')))->toBe(['soon.md'])
        ->and($files($changelog->filter(type: 'fixed', category: 'website')))->toBe([]);
});

it('shows the entries with one of the panel\'s scopes and the entries without a scope', function (string | Closure | null $scope, array $expected) {
    config([
        'filament-changelog.show_unreleased' => false,
        'filament-changelog.scopes' => ['admin', 'branches'],
    ]);

    writeEntry($this->directory, '2026-10-03-admin.md', "title: \"Admin\"\ndate: 2026-10-03 10:00\ntype: new\nscope: admin");
    writeEntry($this->directory, '2026-10-04-both.md', "title: \"Both\"\ndate: 2026-10-04 10:00\ntype: new\nscope: [admin, branches]");

    Filament::setCurrentPanel(Panel::make()->id('panel')->plugin(FilamentChangelogPlugin::make()->scope($scope)));

    expect(entryFiles())->toBe($expected);
})->with([
    'no scopes' => [null, ['2026-10-04-both.md', '2026-10-03-admin.md', '2026-10-01-new.md', '2026-09-01-old.md']],
    'one scope' => ['branches', ['2026-10-04-both.md', '2026-10-01-new.md', '2026-09-01-old.md']],
    'a closure' => [fn () => fn (): array => ['admin'], ['2026-10-04-both.md', '2026-10-03-admin.md', '2026-10-01-new.md', '2026-09-01-old.md']],
]);

it('keeps the unread state per set of scopes', function () {
    $this->actingAs(new GenericUser(['id' => 1]));

    $key = function (?string $scope): string {
        Filament::setCurrentPanel(Panel::make()->id('panel')->plugin(FilamentChangelogPlugin::make()->scope($scope)));

        return ChangelogPage::unreadState()['key'];
    };

    expect($key('branches'))->toBe($key('branches'))
        ->not->toBe($key('admin'))
        ->not->toBe($key(null));
});

it('searches every word in the title, text and version, ignoring case, accents and punctuation', function (string $search, array $expected) {
    writeEntry($this->directory, '2026-09-02-blocks.md', "title: \"Blokken Hero home, Situaties en Stappen\"\ndate: 2026-09-02 10:00\ntype: new", "Je voegt nu **Hero home** toe aan pagina's. Ook bij categorieën.");

    config(['filament-changelog.show_unreleased' => true]);

    $files = array_map(fn (Entry $entry): string => $entry->file, app(Changelog::class)->filter(search: $search));

    expect($files)->toBe($expected);
})->with([
    'words in any order' => ['stappen blokken', ['2026-09-02-blocks.md']],
    'across punctuation' => ['hero home situaties', ['2026-09-02-blocks.md']],
    'without the apostrophe' => ['paginas', ['2026-09-02-blocks.md']],
    'with the apostrophe' => ["pagina's", ['2026-09-02-blocks.md']],
    'without accents' => ['categorieen', ['2026-09-02-blocks.md']],
    'case and prefix' => ['HERO situ', ['2026-09-02-blocks.md']],
    'version' => ['v2.0', ['2026-10-01-new.md']],
    'a word that is missing' => ['blokken menu', []],
]);

it('offers only the types and categories the entries use', function () {
    config(['filament-changelog.show_unreleased' => true]);

    expect(app(Changelog::class)->filterOptions())->toBe([
        'types' => ['new' => 'New', 'fixed' => 'Fixed'],
        'categories' => ['cms' => 'CMS', 'website' => 'Website'],
    ]);
});

it('caches the rendered HTML with the entries', function () {
    config(['filament-changelog.cache' => true, 'cache.default' => 'array', 'filament-changelog.show_unreleased' => true]);

    app(Changelog::class)->entries();

    $cached = Illuminate\Support\Facades\Cache::get('filament-changelog.entries.v8')['entries'];
    $soon = collect($cached)->firstWhere('file', 'soon.md');

    expect($soon['html'])->toBe("<p>You can now search the website.</p>\n");

    app()->forgetScopedInstances();

    expect((string) collect(app(Changelog::class)->entries())->firstWhere('file', 'soon.md')->html())->toBe($soon['html']);
});

it('picks up an edited entry from the cache, even when the size and time stay the same', function () {
    config(['filament-changelog.cache' => true, 'cache.default' => 'array']);

    $path = $this->directory . '/2026-09-01-old.md';
    $mtime = filemtime($path);

    expect(collect(app(Changelog::class)->entries())->firstWhere('file', '2026-09-01-old.md')->title)->toBe('Old');

    file_put_contents($path, str_replace('title: "Old"', 'title: "Odd"', (string) file_get_contents($path)));
    touch($path, $mtime);
    clearstatcache();
    app()->forgetScopedInstances();

    expect(collect(app(Changelog::class)->entries())->firstWhere('file', '2026-09-01-old.md')->title)->toBe('Odd');
});

it('picks up an image added to a subfolder of images/ from the cache', function () {
    config(['filament-changelog.cache' => true, 'cache.default' => 'array']);
    File::ensureDirectoryExists($this->directory . '/images/october');
    writeEntry($this->directory, '2026-10-03-photo.md', "title: \"Photo\"\ndate: 2026-10-03 10:00\ntype: new\nimage: images/october/list.png");

    expect(entryFiles())->not->toContain('2026-10-03-photo.md');

    $mtime = filemtime($this->directory . '/images');
    file_put_contents($this->directory . '/images/october/list.png', 'png');
    touch($this->directory . '/images', $mtime);
    clearstatcache();
    app()->forgetScopedInstances();

    expect(entryFiles())->toContain('2026-10-03-photo.md');
});

it('keeps versions, days and unreleased entries in their own groups, whatever the version is called', function () {
    config(['filament-changelog.show_unreleased' => true]);
    writeEntry($this->directory, '2026-09-01-named-like-a-day.md', "title: \"Day version\"\ndate: 2026-09-01 12:00\ntype: new\nversion: \"2026-09-01\"");
    writeEntry($this->directory, '2026-08-01-named-unreleased.md', "title: \"Unreleased version\"\ndate: 2026-08-01 12:00\ntype: new\nversion: unreleased");

    $groups = app(Changelog::class)->groups();

    expect(array_column($groups, 'label'))->toBe(['Not live yet', 'v2.0.0', '2026-09-01', '1 September 2026', 'unreleased'])
        ->and(array_map(fn (array $group): int => count($group['entries']), $groups))->toBe([1, 1, 1, 1, 1]);
});

it('skips a symlink to an entry that no longer exists', function () {
    symlink($this->directory . '/gone.md', $this->directory . '/2026-10-05-gone.md');

    expect(entryFiles())->toBe(['2026-10-01-new.md', '2026-09-01-old.md']);
});

it('shows an entry dated in the future from that moment', function () {
    writeEntry($this->directory, '2026-11-01-later.md', "title: \"Later\"\ndate: 2026-11-01 09:00\ntype: new");
    config(['filament-changelog.show_unreleased' => false]);

    $this->travelTo('2026-11-01 08:59:00');
    expect(entryFiles())->not->toContain('2026-11-01-later.md');

    $this->travelTo('2026-11-01 09:00:00');
    app()->forgetScopedInstances();
    expect(entryFiles()[0])->toBe('2026-11-01-later.md');
});

it('lists the types and categories in php artisan about', function () {
    config(['filament-changelog.categories' => ['cms' => [], 'emails' => ['label' => 'E-mails']]]);

    $this->artisan('about', ['--only' => 'filament_changelog'])
        ->expectsOutputToContain('new (New), improved (Improved), fixed (Fixed)')
        ->expectsOutputToContain('cms (CMS), emails (E-mails)')
        ->assertSuccessful();
});
