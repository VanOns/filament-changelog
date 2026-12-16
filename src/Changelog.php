<?php

namespace VanOns\FilamentChangelog;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Reads, caches, filters and groups the changelog entries of the configured folder.
 */
class Changelog
{
    protected const CACHE_KEY = 'filament-changelog.entries.v8';

    /**
     * Visible entries per set of scopes.
     *
     * @var array<string, list<Entry>>
     */
    protected array $entries = [];

    public function __construct(
        protected EntryParser $parser,
    ) {
    }

    /**
     * The configured entries folder, without a trailing slash.
     */
    public function directory(): string
    {
        return rtrim((string) config('filament-changelog.path'), '/');
    }

    /**
     * Valid entries, unreleased first when shown, then newest first. Entries dated in the future show from that moment.
     * With the current panel's scopes, only entries without a scope or with one of them.
     *
     * @return list<Entry>
     */
    public function entries(): array
    {
        $showUnreleased = (bool) config('filament-changelog.show_unreleased', false);
        $now = now();
        $scopes = FilamentChangelogPlugin::current()->getScopes();

        $key = $scopes === null ? '*' : 'scopes:' . implode(',', $scopes);

        return $this->entries[$key] ??= array_values(array_filter(
            $this->load(),
            fn (Entry $entry): bool => ($entry->date ? $entry->date->lessThanOrEqualTo($now) : $showUnreleased)
                && ($scopes === null || $entry->scopes === [] || array_intersect($entry->scopes, $scopes) !== []),
        ));
    }

    /**
     * The newest entries, for the dashboard widget.
     *
     * @return list<Entry>
     */
    public function latest(int $limit): array
    {
        return array_slice($this->entries(), 0, $limit);
    }

    /**
     * Entries matching a search, a type and a category; empty values match everything.
     * The search finds entries whose title, text or version contain every word, in any order.
     *
     * @param  list<Entry>|null  $entries  defaults to all entries
     * @return list<Entry>
     */
    public function filter(?array $entries = null, string $search = '', string $type = '', string $category = ''): array
    {
        $words = array_filter(explode(' ', static::searchable($search)));

        return array_values(array_filter(
            $entries ?? $this->entries(),
            fn (Entry $entry): bool => $this->matches($entry, $words)
                && ($type === '' || $entry->type === $type)
                && ($category === '' || in_array($category, $entry->categories, true)),
        ));
    }

    /**
     * Lowercase ASCII words, so case, accents, punctuation and Markdown don't matter:
     * "Pagina's **inplannen**" and "paginas inplannen" match. Apostrophes join a word instead of splitting it.
     */
    public static function searchable(string $text): string
    {
        $text = str_replace(["'", '’', '‘', '`'], '', Str::lower(Str::ascii($text)));

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $text));
    }

    /**
     * @param  array<string>  $words
     */
    protected function matches(Entry $entry, array $words): bool
    {
        if ($words === []) {
            return true;
        }

        $haystack = static::searchable($entry->title . ' ' . $entry->body . ' ' . $entry->version);

        foreach ($words as $word) {
            if (!str_contains($haystack, $word)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The types and categories the entries use, as key => label in config order.
     *
     * @return array{types: array<string, string>, categories: array<string, string>}
     */
    public function filterOptions(): array
    {
        $types = array_unique(array_map(fn (Entry $entry): string => $entry->type, $this->entries()));
        $categories = array_unique(array_merge([], ...array_map(fn (Entry $entry): array => $entry->categories, $this->entries())));

        return [
            'types' => array_map(fn (array $term): string => $term['label'], array_intersect_key(Terms::types(), array_flip($types))),
            'categories' => array_map(fn (array $term): string => $term['label'], array_intersect_key(Terms::categories(), array_flip($categories))),
        ];
    }

    /**
     * Entries grouped by version, or by day for entries without one. Unreleased entries get their own group.
     * `dated` tells whether the entries show their own date: only in version groups, which can span days.
     *
     * @param  list<Entry>|null  $entries  defaults to all entries
     * @return list<array{label: string, description: ?string, dated: bool, entries: list<Entry>}>
     */
    public function groups(?array $entries = null): array
    {
        $entries ??= $this->entries();
        $groups = [];

        foreach ($entries as $entry) {
            $key = $this->groupKey($entry);

            $groups[$key] ??= $entry->isReleased() ? [
                'label' => $entry->version ?? (string) $entry->formatDate(),
                'description' => $entry->version
                    ? (string) __('filament-changelog::changelog.released_on', ['date' => $entry->formatDate()])
                    : null,
                'dated' => $entry->version !== null,
                'entries' => [],
            ] : [
                'label' => (string) __('filament-changelog::changelog.unreleased'),
                'description' => null,
                'dated' => false,
                'entries' => [],
            ];

            $groups[$key]['entries'][] = $entry;
        }

        return array_values($groups);
    }

    /**
     * Prefixed, so a version can't share a key with a day or the unreleased group, whatever it's called.
     * All entries of a version share one group, placed where its newest entry is.
     */
    protected function groupKey(Entry $entry): string
    {
        if (!$entry->date) {
            return 'unreleased';
        }

        return $entry->version !== null ? "version:{$entry->version}" : 'day:' . $entry->date->format('Y-m-d');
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
            return array_values(array_map(Entry::fromArray(...), $cached['entries']));
        }

        $entries = array_map(fn (Entry $entry): array => $entry->toArray(), $this->parseEntries(log: true));

        Cache::forever(static::CACHE_KEY, [
            'fingerprint' => $fingerprint,
            'entries' => $entries,
        ]);

        return array_map(Entry::fromArray(...), $entries);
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
     * Changes whenever an entry is added, removed or edited, or an image is added or removed, also in a subfolder
     * of `images/`: entries are only valid when their images exist. Runs on every request, hashing each entry and
     * listing each image; cheap for the tens to hundreds of small files a changelog has.
     */
    protected function fingerprint(): string
    {
        $directory = $this->directory();
        $parts = [$directory, config('app.timezone'), Terms::fingerprint()];

        foreach ($this->files($directory) as $path) {
            $parts[] = basename($path) . ':' . hash_file('xxh128', $path);
        }

        if (is_dir($directory . '/images')) {
            $images = File::allFiles($directory . '/images');

            $parts[] = 'images:' . implode(',', array_map(fn (SplFileInfo $image): string => $image->getRelativePathname(), $images));
        }

        return md5(implode('|', $parts));
    }

    /**
     * The entry files; a symlink to nothing isn't one, so it can't break the page.
     *
     * @return list<string>
     */
    protected function files(string $directory): array
    {
        $files = array_values(array_filter(glob($directory . '/*.md') ?: [], is_file(...)));

        sort($files);

        return $files;
    }
}
