<?php

use Illuminate\Support\Facades\File;
use VanOns\FilamentChangelog\EntryParser;
use VanOns\FilamentChangelog\ParseResult;

uses(Tests\TestCase::class)->in('Unit');
uses(Tests\FeatureTestCase::class)->in('Feature');

/**
 * A fresh, empty entries folder, set as the configured path.
 */
function changelogDirectory(): string
{
    $directory = sys_get_temp_dir() . '/filament-changelog-' . uniqid();

    File::ensureDirectoryExists($directory);

    config([
        'filament-changelog.path' => $directory,
        'filament-changelog.cache' => false,
    ]);

    return $directory;
}

function writeEntry(string $directory, string $file, string $frontmatter, string $body = 'You can now schedule pages.'): string
{
    $path = $directory . '/' . $file;

    file_put_contents($path, "---\n" . trim($frontmatter) . "\n---\n" . $body . "\n");

    return $path;
}

function parseEntry(string $directory, string $file): ParseResult
{
    return app(EntryParser::class)->parse($directory . '/' . $file, $directory);
}

/**
 * A user of the test panel, logged in.
 */
function actingAsUser(int $id = 1): Tests\Fixtures\User
{
    $user = new Tests\Fixtures\User(['id' => $id, 'name' => 'Sam Jansen', 'email' => 'sam@example.com']);

    test()->actingAs($user);

    return $user;
}
