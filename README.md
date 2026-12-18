<p align="center" class="filament-hidden"><img src="https://raw.githubusercontent.com/VanOns/filament-changelog/main/art/social-card.png" alt="Social card of Filament Changelog"></p>

# Filament Changelog

[![Latest version on GitHub](https://img.shields.io/github/release/VanOns/filament-changelog.svg?style=flat-square)](https://github.com/VanOns/filament-changelog/releases)
[![Total downloads](https://img.shields.io/packagist/dt/van-ons/filament-changelog.svg?style=flat-square)](https://packagist.org/packages/van-ons/filament-changelog)
[![GitHub issues](https://img.shields.io/github/issues/VanOns/filament-changelog?style=flat-square)](https://github.com/VanOns/filament-changelog/issues)
[![License](https://img.shields.io/github/license/VanOns/filament-changelog?style=flat-square)](https://github.com/VanOns/filament-changelog/blob/main/LICENSE.md)
[![Plumb score](https://img.shields.io/badge/dynamic/regex?url=https%3A%2F%2Fplumbphp.dev%2Fbadges%2Fvan-ons%2Ffilament-changelog%2Fcomposite.svg&search=%3Ctitle%3Eplumb%3A%5Cs%2A%28%5B%5E%3C%5D%2B%29%3C&replace=%241&label=plumb&style=flat-square)](https://plumbphp.dev/van-ons/filament-changelog)

Show a client-facing changelog on its own page in your Filament admin panel, so the people using the panel can see what's new and what has changed.

## Quick start

> For Filament version compatibility, see [Compatibility](https://github.com/VanOns/filament-changelog/blob/main/docs/compatibility.md).

### Requirements

- PHP 8.2 or higher
- Laravel 12 or 13
- Filament 4.17+ or 5.10+

### Installation

Start by installing the package via Composer:

```bash
composer require van-ons/filament-changelog
```

### Usage

Register the plugin in your panel provider:

```php
use VanOns\FilamentChangelog\FilamentChangelogPlugin;

$panel->plugins([
    FilamentChangelogPlugin::make(),
]);
```

Then add entries to `resources/changelog/`, one Markdown file per entry:

```markdown
---
title: "Schedule pages"
date: 2026-10-22 14:30
type: new
category: cms
---
You can now publish a page automatically at a later moment. Pick a date and time under **Publish at**.
```

Or let the package create the file from a template, with today's date in its name:

```bash
php artisan changelog:make "Schedule pages"
```

Check the entries with `php artisan changelog:validate`. See [Entries](https://github.com/VanOns/filament-changelog/blob/main/docs/entries.md) for all keys.

To make sure pull requests that change what users see come with an entry, add the [changelog entry check](https://github.com/VanOns/filament-changelog/blob/main/docs/changelog-entry-check.md) GitHub Action.

### Releasing

When changes go live some time after they're written, a date set while writing is wrong by then. Write those entries as `<slug>.md` with `date: unreleased`, and date them when going live:

```bash
php artisan changelog:release            # add --tag=v2.9.1 to set the version, --dry-run to preview
```

Unreleased entries show as **Not live yet** outside production, so they can be checked on a test server, and stay hidden in production until they're released. Run the command by hand before going live, or in your deploy workflow. See [Releasing](https://github.com/VanOns/filament-changelog/blob/main/docs/releasing.md) for ready-made setups.

### Laravel Boost

The package ships a Boost guideline and a `changelog` skill for AI agents. Install them with `php artisan boost:install` (see [Installation](https://github.com/VanOns/filament-changelog/blob/main/docs/installation.md#laravel-boost)), then:

- `/changelog` drafts entries for changes since the last entry
- `/changelog init` builds a first changelog from git history
- `/changelog setup` asks what to set up: the release command in your deploy (or a manual release routine), the changelog entry check, the dashboard widget, or several. `/changelog setup release`, `/changelog setup entry-check` and `/changelog setup widget` do one part directly

## Documentation

Please see the [documentation](https://github.com/VanOns/filament-changelog/blob/main/docs/README.md#contents) for detailed information about installation and usage.

## Contributing

Please see [Contributing](https://github.com/VanOns/filament-changelog/blob/main/CONTRIBUTING.md) for more information about how you can contribute.

## Testing

```bash
composer test
```

## Changelog

Please see [Changelog](https://github.com/VanOns/filament-changelog/blob/main/CHANGELOG.md) for more information about what has changed recently.

## Upgrading

Please see [Upgrading](https://github.com/VanOns/filament-changelog/blob/main/UPGRADING.md) for more information about how to upgrade.

## Security

Please see [Security](https://github.com/VanOns/filament-changelog/blob/main/SECURITY.md) for more information about how we deal with security.

## Credits

We would like to thank the following contributors for their contributions to this project:

- [All contributors](https://github.com/VanOns/filament-changelog/graphs/contributors)

## License

The scripts and documentation in this project are released under the [MIT License](https://github.com/VanOns/filament-changelog/blob/main/LICENSE.md).

---

<p align="center"><a href="https://van-ons.nl/" target="_blank"><img src="https://opensource.van-ons.nl/files/cow.png" width="50" alt="Logo of Van Ons"></a></p>
