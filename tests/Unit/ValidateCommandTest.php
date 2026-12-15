<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->directory = changelogDirectory();
});

afterEach(function () {
    File::deleteDirectory($this->directory);
});

it('passes when every entry is valid', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new");

    $this->artisan('changelog:validate')
        ->expectsOutputToContain('1 entries checked, 0 invalid, 0 warnings.')
        ->assertSuccessful();
});

it('fails and names the file and error when an entry is invalid', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages\"\ndate: 2026-10-22 14:30\ntype: new");
    writeEntry($this->directory, '2026-10-23-broken.md', "date: 2026-10-23 10:00\ntype: new");

    $this->artisan('changelog:validate')
        ->expectsOutputToContain('2026-10-23-broken.md')
        ->expectsOutputToContain('`title` is required.')
        ->expectsOutputToContain('2 entries checked, 1 invalid, 0 warnings.')
        ->assertFailed();
});

it('reports warnings without failing', function () {
    writeEntry($this->directory, '2026-10-22-schedule-pages.md', "title: \"Schedule pages.\"\ndate: 2026-10-22 14:30\ntype: new");

    $this->artisan('changelog:validate')
        ->expectsOutputToContain('The title ends with a period.')
        ->expectsOutputToContain('1 entries checked, 0 invalid, 1 warnings.')
        ->assertSuccessful();
});

it('passes on a missing folder, unless --strict is given', function () {
    $missing = $this->directory . '/missing';

    $this->artisan('changelog:validate', ['--path' => $missing])->assertSuccessful();

    $this->artisan('changelog:validate', ['--path' => $missing, '--strict' => true])
        ->expectsOutputToContain('Folder not found')
        ->assertFailed();
});
