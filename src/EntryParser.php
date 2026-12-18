<?php

namespace VanOns\FilamentChangelog;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Throwable;

/**
 * Parses an entry file and checks it against the entry format.
 */
class EntryParser
{
    public const KEYS = ['title', 'date', 'type', 'category', 'scope', 'version', 'highlight', 'image', 'link', 'refs'];

    /**
     * The allowed image extensions, with the content type they're served with.
     */
    public const IMAGE_EXTENSIONS = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
    ];

    public const UNRELEASED = 'unreleased';

    /**
     * The frontmatter block and what follows its closing dashes, which may have spaces after them.
     */
    public const FRONTMATTER = '/\A---[ \t]*\n(.*?)\n---([ \t]*(?:\n.*)?)\z/s';

    public const BYTE_ORDER_MARK = "\u{FEFF}";

    /**
     * Start of the body `changelog:make` writes; entries that still contain it are left out.
     */
    public const PLACEHOLDER = 'Replace this text';

    /**
     * A link CommonMark left without an `href` because its URL isn't safe, like `javascript:`.
     */
    protected const UNSAFE_LINK = '#<a((?:\s+(?!href=)[a-z-]+="[^"]*")*)\s*>(.*?)</a>#s';

    /**
     * An image CommonMark left without a `src` because its URL isn't safe, like `javascript:`.
     */
    protected const UNSAFE_IMAGE = '#<img src=""[^>]*>#';

    /**
     * Fenced code blocks and code spans, where HTML is shown as text.
     */
    protected const CODE = '/^(`{3,}|~{3,}).*?^\1|(`+)(?:(?!\2).)+?\2/ms';

    /**
     * An HTML tag, but not a CommonMark autolink like `<https://example.com>` or `<support@example.com>`.
     */
    protected const HTML_TAG = '#<(?![a-z][a-z0-9+.-]{1,31}:[^\s<>]*>)(?![^\s<>@]+@[^\s<>]+>)/?[a-z][^>]*>#i';

    /**
     * The body as HTML: HTML in the Markdown is stripped, links with an unsafe URL show as plain text and images
     * with one are left out.
     */
    public static function render(string $body): string
    {
        return static::withoutUnsafeUrls(static::markdown($body));
    }

    protected static function withoutUnsafeUrls(string $html): string
    {
        return (string) preg_replace([self::UNSAFE_LINK, self::UNSAFE_IMAGE], ['$2', ''], $html);
    }

    protected static function markdown(string $body): string
    {
        return (string) Str::markdown($body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * The contents without a leading UTF-8 byte order mark, which some editors on Windows add.
     */
    public static function withoutByteOrderMark(string $contents): string
    {
        return str_starts_with($contents, self::BYTE_ORDER_MARK) ? substr($contents, strlen(self::BYTE_ORDER_MARK)) : $contents;
    }

    /**
     * Whether an image path stays inside `images/` and has an allowed extension.
     */
    public static function isSafeImagePath(string $image): bool
    {
        return preg_match('/^images\/[A-Za-z0-9_\/.-]+$/', $image) === 1
            && !str_contains($image, '..')
            && array_key_exists(strtolower(pathinfo($image, PATHINFO_EXTENSION)), self::IMAGE_EXTENSIONS);
    }

    /**
     * Parse one file into an entry, or the errors that keep it out; warnings don't.
     */
    public function parse(string $path, string $directory): ParseResult
    {
        $file = basename($path);
        $contents = static::withoutByteOrderMark(str_replace("\r\n", "\n", (string) file_get_contents($path)));

        if (!preg_match(self::FRONTMATTER, $contents, $match)) {
            return new ParseResult($file, null, ['Missing frontmatter: the file must start with a --- block.']);
        }

        try {
            $data = Yaml::parse($match[1]);
        } catch (ParseException $exception) {
            return new ParseResult($file, null, ['Invalid frontmatter: ' . $exception->getMessage()]);
        }

        if (!is_array($data)) {
            return new ParseResult($file, null, ['The frontmatter must contain keys like `title`, `date` and `type`.']);
        }

        $errors = [];
        $warnings = [];
        $body = trim($match[2]);

        $title = $data['title'] ?? null;

        if (!is_string($title) || trim($title) === '') {
            $errors[] = '`title` is required.';
        } elseif (mb_strlen($title) > 60) {
            $warnings[] = 'The title is longer than 60 characters.';
        } elseif (str_ends_with(trim($title), '.')) {
            $warnings[] = 'The title ends with a period.';
        }

        if (is_string($title) && preg_match(self::HTML_TAG, $title)) {
            $warnings[] = 'The title contains HTML, which shows as text.';
        }

        $unreleased = ($data['date'] ?? null) === self::UNRELEASED;
        $date = $unreleased ? null : $this->parseDate($data['date'] ?? null, $errors);

        $types = array_keys(Terms::types());
        $type = $data['type'] ?? null;

        if (!is_string($type) || !in_array($type, $types, true)) {
            $errors[] = '`type` must be one of: ' . implode(', ', $types) . '.';
        }

        $categories = $data['category'] ?? [];
        $categories = is_string($categories) ? [$categories] : $categories;
        $allowed = array_keys(Terms::categories());

        if (!is_array($categories) || !array_is_list($categories) || array_filter($categories, fn (mixed $category): bool => !is_string($category)) !== []) {
            $errors[] = '`category` must be a category or a list of them, e.g. [cms, website].';
            $categories = [];
        } elseif ($unknown = array_diff($categories, $allowed)) {
            $errors[] = '`category` must be one or more of: ' . ($allowed === [] ? '(none configured)' : implode(', ', $allowed)) . '. Unknown: ' . implode(', ', $unknown) . '.';
        }

        $scopes = $data['scope'] ?? [];
        $scopes = is_string($scopes) ? [$scopes] : $scopes;
        $allowedScopes = Terms::scopes();

        if (!is_array($scopes) || !array_is_list($scopes) || array_filter($scopes, fn (mixed $scope): bool => !is_string($scope)) !== []) {
            $errors[] = '`scope` must be a scope or a list of them, e.g. [admin, branches].';
            $scopes = [];
        } elseif ($unknown = array_diff($scopes, $allowedScopes)) {
            $errors[] = '`scope` must be one or more of: ' . ($allowedScopes === [] ? '(none configured)' : implode(', ', $allowedScopes)) . '. Unknown: ' . implode(', ', $unknown) . '.';
        }

        $version = $data['version'] ?? null;

        if (is_int($version) || is_float($version)) {
            $warnings[] = 'Quote `version`, YAML reads it as a number.';
            $version = (string) $version;
        } elseif ($version !== null && !is_string($version)) {
            $errors[] = '`version` must be a tag name, e.g. v2.9.1.';
        }

        $highlight = $data['highlight'] ?? false;

        if (!is_bool($highlight)) {
            $errors[] = '`highlight` must be true or false.';
        }

        $images = $data['image'] ?? [];
        $images = is_string($images) ? [$images] : $images;

        if (!is_array($images) || !array_is_list($images)) {
            $errors[] = '`image` must be an image or a list of them, e.g. images/name.webp.';
            $images = [];
        }

        foreach ($images as $image) {
            if (!is_string($image) || !self::isSafeImagePath($image)) {
                $errors[] = '`image` must be a PNG, JPG, GIF, WebP or AVIF file in images/, e.g. images/name.webp.';
            } elseif (!is_file($directory . '/' . $image)) {
                $errors[] = "Image not found: {$image}.";
            }
        }

        $link = $data['link'] ?? null;

        if ($link !== null && !static::isValidLink($link)) {
            $errors[] = '`link` must be a Filament page or resource class, a path starting with /, or an http(s) URL.';
            $link = null;
        }

        if ($date && $date->isFuture()) {
            $warnings[] = "The date is in the future: the entry shows from {$date->format('Y-m-d H:i')}.";
        }

        $refs = $data['refs'] ?? [];

        if (!is_array($refs) || !array_is_list($refs)) {
            $errors[] = '`refs` must be a list.';
            $refs = [];
        }

        foreach (array_diff(array_keys($data), self::KEYS) as $key) {
            $warnings[] = "Unknown key `{$key}`.";
        }

        if ($unreleased) {
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*\.md$/', $file) || preg_match('/^\d{4}-\d{2}-\d{2}-/', $file)) {
                $errors[] = 'An unreleased entry is named slug.md, without a date. `changelog:release` adds the date.';
            }
        } elseif (!preg_match('/^(\d{4}-\d{2}-\d{2})-[a-z0-9]+(?:-[a-z0-9]+)*\.md$/', $file, $name)) {
            $errors[] = 'The file name must be YYYY-MM-DD-slug.md, with a lowercase slug of letters, digits and dashes.';
        } elseif ($date && $name[1] !== $date->format('Y-m-d')) {
            $errors[] = "The file name date {$name[1]} doesn't match `date` {$date->format('Y-m-d')}.";
        }

        if ($body === '') {
            $errors[] = 'The body is empty.';
        } elseif (str_contains($body, self::PLACEHOLDER)) {
            $errors[] = 'The body still contains the placeholder text.';
        }

        if (preg_match('/^#{1,6}\s/m', $body)) {
            $warnings[] = 'The body contains a heading; use plain paragraphs.';
        }

        if (preg_match(self::HTML_TAG, (string) preg_replace(self::CODE, '', $body))) {
            $warnings[] = 'The body contains HTML, which is stripped.';
        }

        $html = static::markdown($body);

        if (preg_match(self::UNSAFE_LINK, $html)) {
            $warnings[] = 'The body contains a link with an unsafe URL, like javascript:, which shows as text.';
        }

        if (preg_match(self::UNSAFE_IMAGE, $html)) {
            $warnings[] = 'The body contains an image with an unsafe URL, like javascript:, which is left out.';
        }

        if (preg_match('/^\s*\|.*\|\s*$/m', $body)) {
            $warnings[] = 'The body contains a table.';
        }

        if ($errors !== []) {
            return new ParseResult($file, null, $errors, $warnings);
        }

        return new ParseResult($file, new Entry(
            file: $file,
            title: trim($title),
            date: $date,
            type: $type,
            body: $body,
            version: $version,
            highlight: $highlight,
            images: array_values(array_unique($images)),
            refs: array_values(array_map(strval(...), array_filter($refs, is_scalar(...)))),
            categories: array_values(array_unique($categories)),
            link: $link,
            scopes: array_values(array_unique($scopes)),
            renderedHtml: static::withoutUnsafeUrls($html),
        ), [], $warnings);
    }

    /**
     * Whether a link is a Filament page or resource class, a path starting with /, or an http(s) URL.
     */
    public static function isValidLink(mixed $link): bool
    {
        if (!is_string($link) || $link === '') {
            return false;
        }

        if (preg_match('#^(/(?![/\\\\])|https?://)#i', $link)) {
            return true;
        }

        return class_exists($link)
            && (is_subclass_of($link, \Filament\Pages\Page::class) || is_subclass_of($link, \Filament\Resources\Resource::class));
    }

    /**
     * @param  list<string>  $errors
     */
    protected function parseDate(mixed $value, array &$errors): ?CarbonImmutable
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value)) {
            $errors[] = '`date` must be YYYY-MM-DD HH:MM, with a time and without seconds, or `unreleased`.';

            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('Y-m-d H:i', $value, config('app.timezone'));
        } catch (Throwable) {
            $date = null;
        }

        if (!$date || $date->format('Y-m-d H:i') !== $value) {
            $errors[] = "`date` {$value} is not a valid date.";

            return null;
        }

        return $date;
    }
}
