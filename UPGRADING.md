# Upgrading

We aim to make upgrading between versions as smooth as possible, but sometimes it involves specific steps to be taken.
This document will outline those steps. And as much as we try to cover all cases, we might miss some. If you come
across such a case, please let us know by [opening an issue](https://github.com/VanOns/filament-changelog/issues), or by
adding it yourself and creating a pull request.

## From v0.x to v1.0

* Filament `^4.17` or `^5.10` is now required. Update Filament first if your project runs an older version.
* v1 drops Laravel 11, which no longer gets security fixes: Laravel 12 and 13 and PHP 8.2 and up stay supported.

### Also when coming from v0.0.3 or lower

* `VanOns\FilamentChangelog\Enums\EntryType` is removed: types now come from the `types` config. `Entry::$type` is the type's key as a string; use `$entry->typeTerm()` for its label, color and icon.
* Published views: replace `$entry->type->value` with `$entry->type`, `$entry->type->getLabel()` with `$entry->typeTerm()['label']` and `$entry->type->getColor()` with `$entry->typeTerm()['color']`. The search view is now included by the new `filters` view.
* `Entry::$image` is now `Entry::$images`, a list. In a published `partials/entry` view, `$imageUrl` is now `$imageUrls`; the page's `getImageUrl()` is now `getImageUrls()`.
* A published config keeps working: without `types` and `categories` keys, the package defaults are used. Copy them from the package config to change them.

<!-- EXAMPLE -->
<!--
## v1 to v2

* Remove the `foo` column from the `bar` table.
* Add the `baz` column to the `bar` table.
* Run `php artisan migrate` to update the database.
-->
