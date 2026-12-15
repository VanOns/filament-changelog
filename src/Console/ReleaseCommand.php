<?php

namespace VanOns\FilamentChangelog\Console;

use Illuminate\Console\Command;
use VanOns\FilamentChangelog\Changelog;
use VanOns\FilamentChangelog\Console\Concerns\ResolvesEntriesFolder;
use VanOns\FilamentChangelog\EntryParser;

/**
 * Dates the unreleased entries when they go live, and renames them to YYYY-MM-DD-slug.md.
 */
class ReleaseCommand extends Command
{
    use ResolvesEntriesFolder;

    protected $signature = 'changelog:release
        {--tag= : Release tag to set as `version`, e.g. v2.9.1}
        {--path= : Folder with the entries, defaults to the configured path}
        {--dry-run : Show what would be released without changing files}
        {--strict : Fail when the entries folder does not exist}';

    protected $description = 'Give unreleased changelog entries the current date';

    public function handle(Changelog $changelog): int
    {
        $directory = $this->entriesFolder($changelog);

        if ($this->failsOnMissingFolder($directory, (bool) $this->option('strict'))) {
            return self::FAILURE;
        }

        $date = now()->format('Y-m-d H:i');
        $tag = $this->option('tag') ?: null;
        $dryRun = (bool) $this->option('dry-run');
        $released = 0;

        foreach ($changelog->parseAll($directory) as $result) {
            $path = $directory . '/' . $result->file;
            $contents = str_replace("\r\n", "\n", (string) file_get_contents($path));

            if (!preg_match('/\A---\n(.*?)\n---(\n.*)?\z/s', $contents, $match) || !$this->isUnreleased($match[1])) {
                continue;
            }

            if (!$result->entry) {
                $this->components->warn("{$result->file} skipped: " . implode(' ', $result->errors));

                continue;
            }

            $file = substr($date, 0, 10) . '-' . $result->file;

            if (file_exists($directory . '/' . $file)) {
                $this->components->warn("{$result->file} skipped: {$file} already exists.");

                continue;
            }

            $this->components->twoColumnDetail($result->file, $file);
            $released++;

            if ($dryRun) {
                continue;
            }

            // Write the dated file before removing the unreleased one, so a failed write loses nothing.
            file_put_contents($directory . '/' . $file, "---\n" . $this->stamp($match[1], $date, $tag) . "\n---" . ($match[2] ?? ''));
            unlink($path);
        }

        if ($released === 0) {
            $this->components->info('Nothing to release.');

            return self::SUCCESS;
        }

        $this->components->info(sprintf(
            '%s %d %s at %s%s.',
            $dryRun ? 'Would release' : 'Released',
            $released,
            $released === 1 ? 'entry' : 'entries',
            $date,
            $tag ? " as {$tag}" : '',
        ));

        return self::SUCCESS;
    }

    protected function isUnreleased(string $frontmatter): bool
    {
        return preg_match('/^date:[ \t]*(["\']?)' . EntryParser::UNRELEASED . '\1[ \t]*$/m', $frontmatter) === 1;
    }

    protected function stamp(string $frontmatter, string $date, ?string $tag): string
    {
        $frontmatter = (string) preg_replace_callback('/^date:.*$/m', fn (): string => "date: {$date}", $frontmatter, 1);

        if ($tag === null) {
            return $frontmatter;
        }

        $version = 'version: ' . (is_numeric($tag) ? "\"{$tag}\"" : $tag);

        if (preg_match('/^version:.*$/m', $frontmatter)) {
            return (string) preg_replace_callback('/^version:.*$/m', fn (): string => $version, $frontmatter, 1);
        }

        return (string) preg_replace_callback('/^(type:.*)$/m', fn (array $match): string => $match[1] . "\n" . $version, $frontmatter, 1);
    }
}
