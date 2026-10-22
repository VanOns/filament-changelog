<?php

namespace VanOns\FilamentChangelog;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class Changelog
{
    protected const CACHE_KEY = 'filament-changelog.entries.v2';

    /**
     * @var list<Entry>|null
     */
    protected ?array $entries = null;

    public function __construct(
        protected EntryParser $parser,
    ) {
    }

    public function directory(): string
    {
        return rtrim((string) config('filament-changelog.path'), '/');
    }

    /**
     * Valid entries, unreleased first when shown, then newest first.
     *
     * @return list<Entry>
     */
    public function entries(): array
    {
        return $this->entries ??= config('filament-changelog.show_unreleased', false)
            ? $this->load()
            : array_values(array_filter($this->load(), fn (Entry $entry): bool => $entry->isReleased()));
    }

    /**
     * @return list<Entry>
     */
    public function latest(int $limit): array
    {
        return array_slice($this->entries(), 0, $limit);
    }

    /**
     * Entries grouped by version, or by month for entries without one. Unreleased entries get their own group.
     *
     * @param  list<Entry>|null  $entries  defaults to all entries
     * @return list<array{label: string, description: ?string, entries: list<Entry>}>
     */
    public function groups(?array $entries = null): array
    {
        $entries ??= $this->entries();
        $groups = [];
        $locale = app()->getLocale();

        foreach ($entries as $entry) {
            $key = $this->groupKey($entry);

            $groups[$key] ??= $entry->date ? [
                'label' => $entry->version ?? ucfirst($entry->date->locale($locale)->translatedFormat('F Y')),
                'description' => $entry->version
                    ? __('filament-changelog::changelog.released_on', ['date' => $entry->date->locale($locale)->translatedFormat('j F Y')])
                    : null,
                'entries' => [],
            ] : [
                'label' => __('filament-changelog::changelog.unreleased'),
                'description' => null,
                'entries' => [],
            ];

            $groups[$key]['entries'][] = $entry;
        }

        return array_values($groups);
    }

    protected function groupKey(Entry $entry): string
    {
        if (!$entry->date) {
            return EntryParser::UNRELEASED;
        }

        return $entry->version ?? $entry->date->format('Y-m');
    }


    /**
     * Every file in the folder, valid or not.
     *
     * @return list<ParseResult>
     */
    public function parseAll(?string $directory = null): array
    {
        $directory ??= $this->directory();

        return array_map(
            fn (string $path): ParseResult => $this->parser->parse($path, $directory),
            $this->files($directory),
        );
    }

    /**
     * Absolute path of an entry image, or null when it's missing or outside the images folder.
     */
    public function imagePath(string $image): ?string
    {
        if (!EntryParser::isSafeImagePath($image)) {
            return null;
        }

        $base = realpath($this->directory() . '/images');
        $path = realpath($this->directory() . '/' . $image);

        if (!$base || !$path || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
            return null;
        }

        return $path;
    }

    public function flush(): void
    {
        $this->entries = null;

        Cache::forget(static::CACHE_KEY);
    }

    /**
     * @return list<Entry>
     */
    protected function load(): array
    {
        if (!config('filament-changelog.cache', true)) {
            return $this->parseEntries(log: false);
        }

        $fingerprint = $this->fingerprint();
        $cached = Cache::get(static::CACHE_KEY);

        if (is_array($cached) && ($cached['fingerprint'] ?? null) === $fingerprint) {
            return array_map(Entry::fromArray(...), $cached['entries']);
        }

        $entries = $this->parseEntries(log: true);

        Cache::forever(static::CACHE_KEY, [
            'fingerprint' => $fingerprint,
            'entries' => array_map(fn (Entry $entry): array => $entry->toArray(), $entries),
        ]);

        return $entries;
    }

    /**
     * @return list<Entry>
     */
    protected function parseEntries(bool $log): array
    {
        $entries = [];

        foreach ($this->parseAll() as $result) {
            if ($result->entry) {
                $entries[] = $result->entry;
            } elseif ($log) {
                Log::warning("Changelog entry {$result->file} skipped: " . implode(' ', $result->errors));
            }
        }

        usort($entries, fn (Entry $a, Entry $b): int => [$b->date?->getTimestamp() ?? PHP_INT_MAX, $b->highlight] <=> [$a->date?->getTimestamp() ?? PHP_INT_MAX, $a->highlight]
            ?: [Terms::rank($a->type), $a->file] <=> [Terms::rank($b->type), $b->file]);

        return $entries;
    }

    /**
     * Changes whenever an entry or image is added, removed or edited.
     */
    protected function fingerprint(): string
    {
        $directory = $this->directory();
        $parts = [$directory, config('app.timezone'), Terms::fingerprint()];

        foreach ($this->files($directory) as $path) {
            $parts[] = basename($path) . ':' . filemtime($path) . ':' . filesize($path);
        }

        if (is_dir($directory . '/images')) {
            $parts[] = 'images:' . filemtime($directory . '/images');
        }

        return md5(implode('|', $parts));
    }

    /**
     * @return list<string>
     */
    protected function files(string $directory): array
    {
        $files = glob($directory . '/*.md') ?: [];

        sort($files);

        return $files;
    }
}
