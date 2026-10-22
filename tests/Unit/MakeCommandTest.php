<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->directory = changelogDirectory();
    $this->travelTo('2026-10-22 14:30:00');
});

afterEach(function () {
    File::deleteDirectory($this->directory);
});

it('creates a dated entry from the template, and the folder', function () {
    $directory = $this->directory . '/changelog';

    $this->artisan('changelog:make', ['name' => "Pagina's inplannen", '--path' => $directory])->assertSuccessful();

    expect(file_get_contents($directory . '/2026-10-22-paginas-inplannen.md'))
        ->toContain('title: "Pagina\'s inplannen"', 'date: 2026-10-22 14:30', 'type: new #new, improved, fixed', '#category: cms #cms, website, or a list: [cms, website]', '#link: App\\Filament\\Resources\\PageResource', 'Replace this text.');
});

it('turns a slug into a title', function () {
    $this->artisan('changelog:make', ['name' => 'schedule-pages', '--path' => $this->directory])->assertSuccessful();

    expect(file_get_contents($this->directory . '/2026-10-22-schedule-pages.md'))->toContain('title: "Schedule pages"');
});

it('escapes quotes in the title', function () {
    $this->artisan('changelog:make', ['name' => 'The "new" button', '--path' => $this->directory])->assertSuccessful();

    expect(file_get_contents($this->directory . '/2026-10-22-the-new-button.md'))->toContain('title: "The \"new\" button"');
});

it('creates an unreleased entry', function () {
    $this->artisan('changelog:make', ['name' => 'Schedule pages', '--unreleased' => true, '--path' => $this->directory])->assertSuccessful();

    expect(file_get_contents($this->directory . '/schedule-pages.md'))->toContain('date: unreleased');
});

it('creates an entry that is invalid until the placeholder is replaced', function () {
    $this->artisan('changelog:make', ['name' => 'Schedule pages', '--path' => $this->directory])->assertSuccessful();

    $path = $this->directory . '/2026-10-22-schedule-pages.md';

    expect(parseEntry($this->directory, '2026-10-22-schedule-pages.md')->errors)->toBe(['The body still contains the placeholder text.']);

    file_put_contents($path, str_replace('Replace this text.', 'You can now schedule pages.', file_get_contents($path)));

    expect(parseEntry($this->directory, '2026-10-22-schedule-pages.md')->errors)->toBe([]);
});

it('refuses an existing file', function () {
    $this->artisan('changelog:make', ['name' => 'Schedule pages', '--path' => $this->directory])->assertSuccessful();
    $this->artisan('changelog:make', ['name' => 'Schedule pages', '--path' => $this->directory])->assertFailed();
});

it('refuses a name without letters or digits', function () {
    $this->artisan('changelog:make', ['name' => '!!!', '--path' => $this->directory])->assertFailed();
});
