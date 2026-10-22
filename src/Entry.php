<?php

namespace VanOns\FilamentChangelog;

use Carbon\CarbonImmutable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

final readonly class Entry
{
    /**
     * @param  list<string>  $images
     * @param  list<string>  $refs
     * @param  list<string>  $categories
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
     * @return array{label: string, color: string, icon: ?string}
     */
    public function typeTerm(): array
    {
        return Terms::type($this->type);
    }

    /**
     * @return list<array{label: string, color: string, icon: ?string}>
     */
    public function categoryTerms(): array
    {
        return array_map(Terms::category(...), $this->categories);
    }

    public function slug(): string
    {
        return Str::beforeLast($this->file, '.md');
    }

    /**
     * The body as HTML. Cached entries carry it already, so it's only rendered when a file changes.
     */
    public function html(): HtmlString
    {
        return new HtmlString($this->renderedHtml ?? Str::markdown($this->body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]));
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
            'html' => $this->html()->toHtml(),
        ];
    }

    /**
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
            renderedHtml: $data['html'] ?? null,
        );
    }
}
