# Filament Changelog

> [!WARNING]
> This package is still in development. Please do not use.

[![Latest version on GitHub](https://img.shields.io/github/release/VanOns/filament-changelog.svg?style=flat-square)](https://github.com/VanOns/filament-changelog/releases)
[![Total downloads](https://img.shields.io/packagist/dt/van-ons/filament-changelog.svg?style=flat-square)](https://packagist.org/packages/van-ons/filament-changelog)
[![GitHub issues](https://img.shields.io/github/issues/VanOns/filament-changelog?style=flat-square)](https://github.com/VanOns/filament-changelog/issues)
[![License](https://img.shields.io/github/license/VanOns/filament-changelog?style=flat-square)](https://github.com/VanOns/filament-changelog/blob/main/LICENSE.md)

Show a client-facing changelog on its own page in your Filament admin panel, so the people using the panel can see what's new and what has changed.

## Quick start

> For Filament version compatibility, see [Compatibility](https://github.com/VanOns/filament-changelog/blob/main/docs/compatibility.md).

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
---
You can now publish a page automatically at a later moment. Pick a date and time under **Publish at**.
```

## Documentation

Please see the [documentation](https://github.com/VanOns/filament-changelog/tree/main/docs) for detailed information about installation and usage.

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
