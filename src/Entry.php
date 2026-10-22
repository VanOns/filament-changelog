<?php

namespace VanOns\FilamentChangelog;

use Carbon\CarbonImmutable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use VanOns\FilamentChangelog\Enums\EntryType;

final readonly class Entry
{
    /**
     * @param  list<string>  $refs
     */
    public function __construct(
        public string $file,
        public string $title,
        public ?CarbonImmutable $date,
        public EntryType $type,
        public string $body,
        public ?string $version = null,
        public bool $highlight = false,
        public ?string $image = null,
        public array $refs = [],
    ) {
    }

    /**
     * Unreleased entries have no date until `changelog:release` stamps one.
     */
    public function isReleased(): bool
    {
        return $this->date !== null;
    }

    public function slug(): string
    {
        return Str::beforeLast($this->file, '.md');
    }

    public function html(): HtmlString
    {
        return new HtmlString(Str::markdown($this->body, [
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
            'type' => $this->type->value,
            'body' => $this->body,
            'version' => $this->version,
            'highlight' => $this->highlight,
            'image' => $this->image,
            'refs' => $this->refs,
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
            type: EntryType::from($data['type']),
            body: $data['body'],
            version: $data['version'],
            highlight: $data['highlight'],
            image: $data['image'],
            refs: $data['refs'],
        );
    }
}
