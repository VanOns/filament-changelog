<?php

namespace VanOns\FilamentChangelog\Console;

use Illuminate\Console\Command;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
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
        $tag = $this->option('tag');
        $tag = $tag === null || $tag === '' ? null : (string) $tag;
        $version = $tag === null ? null : $this->quote($tag);

        if ($tag !== null && $version === null) {
            $this->components->error('The --tag must be on one line, without control characters.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $released = 0;

        foreach ($changelog->parseAll($directory) as $result) {
            $path = $directory . '/' . $result->file;
            $raw = (string) file_get_contents($path);
            $contents = EntryParser::withoutByteOrderMark(str_replace("\r\n", "\n", $raw));

            if (!preg_match(EntryParser::FRONTMATTER, $contents, $match)) {
                if ($this->looksUnreleased($contents)) {
                    $this->components->warn("{$result->file} skipped: " . implode(' ', $result->errors));
                }

                continue;
            }

            if (!$this->isUnreleased($match[1])) {
                continue;
            }

            if (!$result->entry) {
                $this->components->warn("{$result->file} skipped: " . implode(' ', $result->errors));

                continue;
            }

            $file = substr($date, 0, 10) . '-' . $result->file;
            $frontmatter = $this->stamp($match[1], $date, $version);

            if ($frontmatter === null || !$this->isStamped($match[1], $frontmatter, $date, $tag)) {
                $keys = $tag === null ? '`date`' : '`date` and `version`';

                $this->components->warn("{$result->file} skipped: {$keys} could not be set without changing the rest of the frontmatter.");
                $this->line("  Write {$keys} on one line each, e.g. `date: unreleased`.");

                continue;
            }

            if (file_exists($directory . '/' . $file) || is_link($directory . '/' . $file)) {
                $this->components->warn("{$result->file} skipped: {$file} already exists.");

                continue;
            }

            $released++;

            if (!$dryRun) {
                if (!$this->move($path, $directory . '/' . $file, $this->rebuild($raw, $frontmatter, $match[2]))) {
                    $released--;

                    if ($released > 0) {
                        $this->components->warn(sprintf('%d %s released before the error.', $released, $released === 1 ? 'entry was' : 'entries were'));
                    }

                    return self::FAILURE;
                }
            }

            $this->components->twoColumnDetail($result->file, $file);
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
            $tag !== null ? " as {$tag}" : '',
        ));

        return self::SUCCESS;
    }

    /**
     * Whether the frontmatter has `date: unreleased`, read the way the parser reads it.
     */
    protected function isUnreleased(string $frontmatter): bool
    {
        try {
            $data = Yaml::parse($frontmatter);
        } catch (ParseException) {
            return $this->looksUnreleased($frontmatter);
        }

        return is_array($data) && ($data['date'] ?? null) === EntryParser::UNRELEASED;
    }

    /**
     * Whether the text has a `date: unreleased` line, for files the parser can't read, so they get a warning.
     */
    protected function looksUnreleased(string $text): bool
    {
        return preg_match('/^date:[ \t]*["\']?' . EntryParser::UNRELEASED . '\b/m', $text) === 1;
    }

    /**
     * The file with the stamped frontmatter, keeping its byte order mark and line endings.
     */
    protected function rebuild(string $raw, string $frontmatter, string $rest): string
    {
        preg_match('/\A(?:' . EntryParser::BYTE_ORDER_MARK . ')?(---[ \t]*)/', $raw, $opening);

        $contents = ($opening[1] ?? '---') . "\n{$frontmatter}\n---{$rest}";

        if (str_contains($raw, "\r\n")) {
            $contents = str_replace("\n", "\r\n", $contents);
        }

        return (str_starts_with($raw, EntryParser::BYTE_ORDER_MARK) ? EntryParser::BYTE_ORDER_MARK : '') . $contents;
    }

    /**
     * Whether the stamped frontmatter reads as the original with only the date, and the version when there's
     * a tag, changed. Anything else means the line-based rewrite went wrong, and the file must not be written.
     */
    protected function isStamped(string $original, string $stamped, string $date, ?string $tag): bool
    {
        try {
            $before = Yaml::parse($original);
            $after = Yaml::parse($stamped);
        } catch (ParseException) {
            return false;
        }

        if (!is_array($before) || !is_array($after)) {
            return false;
        }

        $expected = ['date' => $date] + ($tag === null ? [] : ['version' => $tag]) + $before;

        ksort($expected);
        ksort($after);

        return $after === $expected;
    }

    /**
     * Write the dated file, then remove the unreleased one. The dated file goes first, so a failed
     * write leaves the entry as it was; the error is reported instead of thrown.
     */
    protected function move(string $from, string $to, string $contents): bool
    {
        error_clear_last();
        $written = $this->write($to, $contents);

        if ($written !== strlen($contents)) {
            $this->components->error('Could not write ' . basename($to) . ': ' . (error_get_last()['message'] ?? 'unknown error') . '. ' . basename($from) . ' is unchanged.');

            if ($written !== false) {
                @unlink($to);
            }

            return false;
        }

        error_clear_last();

        if (!$this->remove($from)) {
            $this->components->error('Released ' . basename($to) . ', but could not remove ' . basename($from) . ': ' . (error_get_last()['message'] ?? 'unknown error') . '. Delete it by hand.');

            return false;
        }

        return true;
    }

    /**
     * Create the file and write to it: the bytes written, or false when it couldn't be created. It's never
     * opened when something is at the path already, also not a symlink. Errors are read with `error_get_last()`.
     */
    protected function write(string $path, string $contents): int | false
    {
        $handle = @fopen($path, 'x');

        if ($handle === false) {
            return false;
        }

        $written = @fwrite($handle, $contents);

        fclose($handle);

        return $written === false ? 0 : $written;
    }

    /**
     * Whether the file was removed. Errors are read back with `error_get_last()`.
     */
    protected function remove(string $path): bool
    {
        return @unlink($path);
    }

    /**
     * The tag as a double-quoted YAML string, or null when it doesn't read back as the same tag.
     */
    protected function quote(string $tag): ?string
    {
        $quoted = '"' . addcslashes($tag, '"\\') . '"';

        try {
            return Yaml::parse("version: {$quoted}") === ['version' => $tag] ? $quoted : null;
        } catch (ParseException) {
            return null;
        }
    }

    /**
     * The frontmatter with the date set, and the version when there's a tag. Anything after
     * `unreleased` on its line, like a comment, stays. Null when the date line isn't found.
     */
    protected function stamp(string $frontmatter, string $date, ?string $version): ?string
    {
        $count = 0;
        $frontmatter = (string) preg_replace('/^date:[ \t]*(["\']?)' . EntryParser::UNRELEASED . '\1(?=[ \t]*(?:#.*)?$)/m', "date: {$date}", $frontmatter, 1, $count);

        if ($count === 0) {
            return null;
        }

        if ($version === null) {
            return $frontmatter;
        }

        $line = "version: {$version}";

        if (preg_match('/^version:.*$/m', $frontmatter)) {
            return (string) preg_replace_callback('/^version:.*$/m', fn (): string => $line, $frontmatter, 1);
        }

        if (preg_match('/^type:[ \t]*[^\s#].*$/m', $frontmatter)) {
            return (string) preg_replace_callback('/^type:[ \t]*[^\s#].*$/m', fn (array $match): string => $match[0] . "\n" . $line, $frontmatter, 1);
        }

        return $frontmatter . "\n" . $line;
    }
}
