<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->directory = changelogDirectory();
});

afterEach(function () {
    File::deleteDirectory($this->directory);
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
