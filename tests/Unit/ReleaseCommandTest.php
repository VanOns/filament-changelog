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

    expect(file_get_contents($this->directory . '/2026-10-29-schedule-pages.md'))->toContain("type: new\nversion: v2.9.1")
        ->and(file_get_contents($this->directory . '/2026-10-29-search.md'))->toContain('version: v2.9.1')->not->toContain('v1.0.0');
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

it('keeps the unreleased entry when the released file cannot be written', function () {
    $path = writeEntry($this->directory, 'schedule-pages.md', "title: \"Schedule pages\"\ndate: unreleased\ntype: new");
    $before = file_get_contents($path);
    chmod($this->directory, 0555);

    try {
        $this->artisan('changelog:release', ['--path' => $this->directory])->run();
    } catch (ErrorException $exception) {
        expect($exception->getMessage())->toContain('Permission denied');
    } finally {
        chmod($this->directory, 0755);
    }

    expect($exception ?? null)->toBeInstanceOf(ErrorException::class)
        ->and(file_get_contents($path))->toBe($before)
        ->and($this->directory . '/2026-10-29-schedule-pages.md')->not->toBeFile();
})->skip(fn (): bool => function_exists('posix_getuid') && posix_getuid() === 0, 'Root can write to read-only folders.');
