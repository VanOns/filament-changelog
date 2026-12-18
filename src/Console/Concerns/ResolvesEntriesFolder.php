<?php

namespace VanOns\FilamentChangelog\Console\Concerns;

use VanOns\FilamentChangelog\Changelog;

/**
 * The `--path` and `--strict` options the changelog commands share.
 */
trait ResolvesEntriesFolder
{
    /**
     * The folder from `--path`, or the configured one.
     */
    protected function entriesFolder(Changelog $changelog): string
    {
        $path = $this->option('path');

        return is_string($path) && $path !== '' ? $path : $changelog->directory();
    }

    /**
     * In strict mode, report a missing folder so the command can fail.
     */
    protected function failsOnMissingFolder(string $directory, bool $strict): bool
    {
        if (!$strict || is_dir($directory)) {
            return false;
        }

        $this->components->error("Folder not found: {$directory}");

        return true;
    }
}
