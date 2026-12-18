<?php

namespace VanOns\FilamentChangelog;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Exceptions\NoDefaultPanelSetException;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

/**
 * One parsed changelog entry: a Markdown file with its frontmatter.
 */
final readonly class Entry
{
    /**
     * @param  list<string>  $images
     * @param  list<string>  $refs
     * @param  list<string>  $categories
     * @param  list<string>  $scopes
     */
    public function __construct(
        public string $file,
        public string $title,
        public ?CarbonImmutable $date,
        public string $type,
        public string $body,
        public ?string $version = null,
        public bool $highlight = false,
        public array $images = [],
        public array $refs = [],
        public array $categories = [],
        public ?string $link = null,
        public array $scopes = [],
        protected ?string $renderedHtml = null,
    ) {
    }

    /**
     * Unreleased entries have no date until `changelog:release` stamps one.
     */
    public function isReleased(): bool
    {
        return $this->date !== null;
    }

    /**
     * The label, color and icon of the entry's type.
     *
     * @return array{label: string, color: string, icon: ?string}
     */
    public function typeTerm(): array
    {
        return Terms::type($this->type);
    }

    /**
     * The label, color and icon of each of the entry's categories.
     *
     * @return list<array{label: string, color: string, icon: ?string}>
     */
    public function categoryTerms(): array
    {
        return array_map(Terms::category(...), $this->categories);
    }

    /**
     * Where the entry's button goes: a URL or path as written, or the URL of a Filament page or resource
     * in the current panel and tenant. Null when there's no link, the page isn't in this panel,
     * or its class is gone since the entry was cached.
     */
    public function linkUrl(): ?string
    {
        if ($this->link === null) {
            return null;
        }

        if (str_starts_with($this->link, '/') || preg_match('#^https?://#i', $this->link)) {
            return $this->link;
        }

        if (!class_exists($this->link)) {
            return null;
        }

        try {
            return $this->link::getUrl();
        } catch (NoDefaultPanelSetException | RouteNotFoundException | UrlGenerationException) {
            return null;
        }
    }

    /**
     * The date in the app's locale, e.g. "22 October 2026". Null for unreleased entries.
     */
    public function formatDate(string $format = 'j F Y'): ?string
    {
        $date = $this->date?->locale(app()->getLocale());

        return $date instanceof CarbonInterface ? $date->translatedFormat($format) : null;
    }

    /**
     * Whether the link opens another site, so it opens in a new tab.
     */
    public function linkIsExternal(): bool
    {
        return $this->link !== null && preg_match('#^https?://#i', $this->link) === 1;
    }

    /**
     * The file name without `.md`, used as the entry's anchor on the page.
     */
    public function slug(): string
    {
        return Str::beforeLast($this->file, '.md');
    }

    /**
     * The body as HTML. Cached entries carry it already, so it's only rendered when a file changes.
     */
    public function html(): HtmlString
    {
        return new HtmlString($this->renderedHtml ?? EntryParser::render($this->body));
    }

    /**
     * Scalars only, so the cache never has to unserialize objects.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'file' => $this->file,
            'title' => $this->title,
            'date' => $this->date?->format('Y-m-d H:i'),
            'timezone' => $this->date?->getTimezone()->getName(),
            'type' => $this->type,
            'body' => $this->body,
            'version' => $this->version,
            'highlight' => $this->highlight,
            'images' => $this->images,
            'refs' => $this->refs,
            'categories' => $this->categories,
            'link' => $this->link,
            'scopes' => $this->scopes,
            'html' => $this->html()->toHtml(),
        ];
    }

    /**
     * Rebuild an entry from `toArray()`, e.g. from the cache.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            file: $data['file'],
            title: $data['title'],
            date: $data['date'] === null ? null : CarbonImmutable::createFromFormat('Y-m-d H:i', $data['date'], $data['timezone']),
            type: $data['type'],
            body: $data['body'],
            version: $data['version'],
            highlight: $data['highlight'],
            images: $data['images'],
            refs: $data['refs'],
            categories: $data['categories'] ?? [],
            link: $data['link'] ?? null,
            scopes: $data['scopes'] ?? [],
            renderedHtml: $data['html'] ?? null,
        );
    }
}
