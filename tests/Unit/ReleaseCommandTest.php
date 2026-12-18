<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->directory = changelogDirectory();
    $this->travelTo('2026-10-29 09:12:00');
});

afterEach(function () {
    File::deleteDirectory($this->directory);
});

it('dates unreleased entries and renames them', function () {
    writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");
    $dated = writeEntry($this->directory, '2026-10-01-old.md', "title: \"Old\"\ndate: 2026-10-01 10:00\ntype: fixed");
    $before = file_get_contents($dated);

    $this->artisan('changelog:release', ['--path' => $this->directory])->assertSuccessful();

    expect($this->directory . '/schedule-pages.md')->not->toBeFile()
        ->and(file_get_contents($this->directory . '/2026-10-29-schedule-pages.md'))->toContain('date: 2026-10-29 09:12')
        ->and(parseEntry($this->directory, '2026-10-29-schedule-pages.md')->errors)->toBe([])
        ->and(file_get_contents($dated))->toBe($before);
});

it('sets the version with --tag', function () {
    writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");
    writeEntry($this->directory, 'search.md', "title: \"Search\"\ndate: unreleased\ntype: new\nversion: v1.0.0");

    $this->artisan('changelog:release', ['--path' => $this->directory, '--tag' => 'v2.9.1'])->assertSuccessful();

    expect(file_get_contents($this->directory . '/2026-10-29-schedule-pages.md'))->toContain("type: new\nversion: \"v2.9.1\"")
        ->and(file_get_contents($this->directory . '/2026-10-29-search.md'))->toContain('version: "v2.9.1"')->not->toContain('v1.0.0')
        ->and(parseEntry($this->directory, '2026-10-29-schedule-pages.md')->entry?->version)->toBe('v2.9.1');
});

it('changes nothing with --dry-run', function () {
    $path = writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");
    $before = file_get_contents($path);

    $this->artisan('changelog:release', ['--path' => $this->directory, '--dry-run' => true])
        ->expectsOutputToContain('Would release 1 entry')
        ->assertSuccessful();

    expect(file_get_contents($path))->toBe($before)
        ->and($this->directory . '/2026-10-29-schedule-pages.md')->not->toBeFile();
});

it('skips invalid unreleased entries without failing', function () {
    $path = writeEntry($this->directory, 'broken.md', "date: unreleased\ntype: new");
    $before = file_get_contents($path);

    $this->artisan('changelog:release', ['--path' => $this->directory])
        ->expectsOutputToContain('Nothing to release')
        ->assertSuccessful();

    expect(file_get_contents($path))->toBe($before);
});

it('fails when the folder does not exist with --strict', function () {
    $this->artisan('changelog:release', ['--path' => $this->directory . '/missing', '--strict' => true])->assertFailed();
});

it('keeps the unreleased entry and fails when the released file cannot be written', function () {
    $path = writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");
    $before = file_get_contents($path);
    chmod($this->directory, 0555);

    try {
        $this->artisan('changelog:release', ['--path' => $this->directory])
            ->expectsOutputToContain('Could not write 2026-10-29-schedule-pages.md')
            ->assertFailed();
    } finally {
        chmod($this->directory, 0755);
    }

    expect(file_get_contents($path))->toBe($before)
        ->and($this->directory . '/2026-10-29-schedule-pages.md')->not->toBeFile();
})->skip(fn (): bool => function_exists('posix_getuid') && posix_getuid() === 0, 'Root can write to read-only folders.');

it('releases an entry with a comment after `date: unreleased`', function () {
    writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased # set on release\ntype: new");

    $this->artisan('changelog:release', ['--path' => $this->directory])->assertSuccessful();

    expect($this->directory . '/schedule-pages.md')->not->toBeFile()
        ->and(file_get_contents($this->directory . '/2026-10-29-schedule-pages.md'))->toContain('date: 2026-10-29 09:12 # set on release')
        ->and(parseEntry($this->directory, '2026-10-29-schedule-pages.md')->errors)->toBe([]);
});

it('releases entries the parser reads as unreleased, whatever the quoting', function (string $date) {
    writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: {$date}\ntype: new");

    $this->artisan('changelog:release', ['--path' => $this->directory])->assertSuccessful();

    expect(parseEntry($this->directory, '2026-10-29-schedule-pages.md')->entry?->date?->format('Y-m-d H:i'))->toBe('2026-10-29 09:12');
})->with(['unreleased', '"unreleased"', "'unreleased'", 'unreleased   ']);

it('writes a tag with YAML characters as a quoted string', function (string $tag) {
    writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");

    $this->artisan('changelog:release', ['--path' => $this->directory, '--tag' => $tag])->assertSuccessful();

    expect(parseEntry($this->directory, '2026-10-29-schedule-pages.md')->entry?->version)->toBe($tag);
})->with(['v2.0 #rc', '2.10', 'v1: "beta"', 'C:\\release', 'yes']);

it('rejects a tag that cannot be written on one line', function () {
    $path = writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");

    $this->artisan('changelog:release', ['--path' => $this->directory, '--tag' => "v2.0\ntitle: x"])
        ->expectsOutputToContain('--tag')
        ->assertFailed();

    expect($path)->toBeFile();
});

/**
 * Register a release command whose file writes and removals can be made to fail.
 */
function fakeReleaseCommand(?Closure $write = null, ?Closure $remove = null): void
{
    $command = new class () extends VanOns\FilamentChangelog\Console\ReleaseCommand {
        public ?Closure $fakeWrite = null;

        public ?Closure $fakeRemove = null;

        protected function write(string $path, string $contents): int | false
        {
            return $this->fakeWrite ? ($this->fakeWrite)($path, $contents) : parent::write($path, $contents);
        }

        protected function remove(string $path): bool
        {
            return $this->fakeRemove ? ($this->fakeRemove)($path) : parent::remove($path);
        }
    };

    $command->fakeWrite = $write;
    $command->fakeRemove = $remove;

    app(Illuminate\Contracts\Console\Kernel::class)->registerCommand($command);
}

it('warns about an unreleased entry whose frontmatter is not valid YAML', function () {
    $path = writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\ndate: unreleased\ntype: new");
    $before = file_get_contents($path);

    $this->artisan('changelog:release', ['--path' => $this->directory])
        ->expectsOutputToContain('schedule-pages.md skipped: Invalid frontmatter')
        ->assertSuccessful();

    expect(file_get_contents($path))->toBe($before);
});

it('adds the version when the type is not on one line', function (string $frontmatter) {
    writeEntry($this->directory, 'schedule-pages.md', $frontmatter);

    $this->artisan('changelog:release', ['--path' => $this->directory, '--tag' => 'v3.0.0'])->assertSuccessful();

    $entry = parseEntry($this->directory, '2026-10-29-schedule-pages.md')->entry;

    expect($entry?->version)->toBe('v3.0.0')
        ->and($entry?->type)->toBe('fixed');
})->with([
    'value on the next line' => ["title: \"Schedule pages\"\ndate: unreleased\ntype:\n  fixed"],
    'quoted key' => ["title: \"Schedule pages\"\ndate: unreleased\n\"type\": fixed"],
]);

it('skips an entry it cannot stamp without breaking the frontmatter', function () {
    $path = writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new\nversion: >-\n  v1.0.0");
    $before = file_get_contents($path);

    $this->artisan('changelog:release', ['--path' => $this->directory, '--tag' => 'v3.0.0'])
        ->expectsOutputToContain('schedule-pages.md skipped')
        ->expectsOutputToContain('Nothing to release')
        ->assertSuccessful();

    expect(file_get_contents($path))->toBe($before)
        ->and($this->directory . '/2026-10-29-schedule-pages.md')->not->toBeFile();
});

it('keeps Windows line endings', function () {
    $path = $this->directory . '/schedule-pages.md';
    file_put_contents($path, "---\r\ntitle: \"Schedule pages\"\r\ndate: unreleased\r\ntype: new\r\n---\r\nYou can now schedule pages.\r\n");

    $this->artisan('changelog:release', ['--path' => $this->directory])->assertSuccessful();

    expect(file_get_contents($this->directory . '/2026-10-29-schedule-pages.md'))
        ->toBe("---\r\ntitle: \"Schedule pages\"\r\ndate: 2026-10-29 09:12\r\ntype: new\r\n---\r\nYou can now schedule pages.\r\n");
});

it('removes a partly written file and keeps the entry', function () {
    $path = writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");
    $before = file_get_contents($path);
    fakeReleaseCommand(write: fn (string $path, string $contents): int => (int) file_put_contents($path, substr($contents, 0, 10)));

    $this->artisan('changelog:release', ['--path' => $this->directory])
        ->expectsOutputToContain('Could not write 2026-10-29-schedule-pages.md')
        ->assertFailed();

    expect(file_get_contents($path))->toBe($before)
        ->and($this->directory . '/2026-10-29-schedule-pages.md')->not->toBeFile();
});

it('says how many entries were released before a write failed', function () {
    writeEntry($this->directory, 'alpha.md', "title: \"Alpha\"\ndate: unreleased\ntype: new");
    writeEntry($this->directory, 'beta.md', "title: \"Beta\"\ndate: unreleased\ntype: new");
    fakeReleaseCommand(write: fn (string $path, string $contents): int | false => str_ends_with($path, 'beta.md') ? false : file_put_contents($path, $contents));

    $this->artisan('changelog:release', ['--path' => $this->directory])
        ->expectsOutputToContain('Could not write 2026-10-29-beta.md')
        ->expectsOutputToContain('1 entry was released before the error')
        ->assertFailed();

    expect($this->directory . '/2026-10-29-alpha.md')->toBeFile()
        ->and($this->directory . '/beta.md')->toBeFile();
});

it('fails when the unreleased file cannot be removed', function () {
    writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");
    fakeReleaseCommand(remove: fn (): bool => false);

    $this->artisan('changelog:release', ['--path' => $this->directory])
        ->expectsOutputToContain('could not remove schedule-pages.md')
        ->assertFailed();
});

it('releases a file with a byte order mark or spaces after the frontmatter dashes, and keeps them', function (string $contents, string $expected) {
    file_put_contents($this->directory . '/schedule-pages.md', $contents);

    $this->artisan('changelog:release', ['--path' => $this->directory])->assertSuccessful();

    expect(file_get_contents($this->directory . '/2026-10-29-schedule-pages.md'))->toBe($expected);
})->with([
    'byte order mark' => ["\u{FEFF}---\ntitle: \"Schedule pages\"\ndate: unreleased\ntype: new\n---\nText.\n", "\u{FEFF}---\ntitle: \"Schedule pages\"\ndate: 2026-10-29 09:12\ntype: new\n---\nText.\n"],
    'spaces after the dashes' => ["--- \ntitle: \"Schedule pages\"\ndate: unreleased\ntype: new\n---  \nText.\n", "--- \ntitle: \"Schedule pages\"\ndate: 2026-10-29 09:12\ntype: new\n---  \nText.\n"],
]);

it('warns about a file that looks unreleased but has no frontmatter block', function () {
    $path = $this->directory . '/schedule-pages.md';
    file_put_contents($path, "title: \"Schedule pages\"\ndate: unreleased\ntype: new\n---\nText.\n");

    $this->artisan('changelog:release', ['--path' => $this->directory])
        ->expectsOutputToContain('schedule-pages.md skipped: Missing frontmatter')
        ->assertSuccessful();

    expect($path)->toBeFile();
});

it('does not write through a symlink at the released path', function () {
    writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");
    symlink($this->directory . '/elsewhere.md', $this->directory . '/2026-10-29-schedule-pages.md');

    $this->artisan('changelog:release', ['--path' => $this->directory])
        ->expectsOutputToContain('2026-10-29-schedule-pages.md already exists')
        ->assertSuccessful();

    expect($this->directory . '/elsewhere.md')->not->toBeFile()
        ->and($this->directory . '/schedule-pages.md')->toBeFile();
});

it('sets the version to a tag of 0', function () {
    writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");

    $this->artisan('changelog:release', ['--path' => $this->directory, '--tag' => '0'])
        ->expectsOutputToContain('as 0.')
        ->assertSuccessful();

    expect(parseEntry($this->directory, '2026-10-29-schedule-pages.md')->entry?->version)->toBe('0');
});
