<?php

namespace VanOns\FilamentChangelog;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * The entry types and categories from the config, with their labels, and the scopes.
 */
class Terms
{
    /**
     * @return array<string, array{label: string, color: string, icon: ?string}>
     */
    public static function types(): array
    {
        return static::resolve('types');
    }

    /**
     * @return array<string, array{label: string, color: string, icon: ?string}>
     */
    public static function categories(): array
    {
        return static::resolve('categories');
    }

    /**
     * The scopes an entry can be limited to: a list of names, or names as keys like the categories.
     * They're never shown, so they have no labels.
     *
     * @return list<string>
     */
    public static function scopes(): array
    {
        $scopes = (array) config('filament-changelog.scopes', []);

        return array_map(strval(...), array_is_list($scopes) ? $scopes : array_keys($scopes));
    }

    /**
     * @return array{label: string, color: string, icon: ?string}
     */
    public static function type(string $key): array
    {
        return static::types()[$key] ?? static::fallback($key);
    }

    /**
     * @return array{label: string, color: string, icon: ?string}
     */
    public static function category(string $key): array
    {
        return static::categories()[$key] ?? static::fallback($key);
    }

    /**
     * The keys with their labels, e.g. "`new` (New), `fixed` (Fixed)", for the AI guidelines and `about`.
     *
     * @param  array<string, array{label: string, color: string, icon: ?string}>  $terms
     */
    public static function describe(array $terms): string
    {
        if ($terms === []) {
            return 'none';
        }

        return implode(', ', array_map(
            fn (string $key, array $term): string => "`{$key}` ({$term['label']})",
            array_keys($terms),
            $terms,
        ));
    }

    /**
     * Order of entries with the same date: the order of the types in the config.
     */
    public static function rank(string $type): int
    {
        $rank = array_search($type, array_keys(static::types()), true);

        return $rank === false ? PHP_INT_MAX : $rank;
    }

    /**
     * Changes whenever a type, category or scope is added, removed or renamed.
     */
    public static function fingerprint(): string
    {
        return md5(implode(',', array_keys(static::types())) . '|' . implode(',', array_keys(static::categories())) . '|' . implode(',', static::scopes()));
    }

    /**
     * @return array<string, array{label: string, color: string, icon: ?string}>
     */
    protected static function resolve(string $kind): array
    {
        $terms = [];

        foreach ((array) config("filament-changelog.{$kind}", []) as $key => $options) {
            $key = (string) $key;
            $options = is_array($options) ? $options : [];
            $translation = "filament-changelog::changelog.{$kind}.{$key}";

            $terms[$key] = [
                'label' => isset($options['label'])
                    ? __((string) $options['label'])
                    : (Lang::has($translation) ? __($translation) : Str::headline($key)),
                'color' => (string) ($options['color'] ?? 'gray'),
                'icon' => isset($options['icon']) ? (string) $options['icon'] : null,
            ];
        }

        return $terms;
    }

    /**
     * @return array{label: string, color: string, icon: ?string}
     */
    protected static function fallback(string $key): array
    {
        return ['label' => Str::headline($key), 'color' => 'gray', 'icon' => null];
    }
}
