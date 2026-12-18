# Installation

Start by installing the package via Composer:

```bash
composer require van-ons/filament-changelog
```

The page uses a small stylesheet. Filament publishes it with its other assets; run this when it's missing:

```bash
php artisan filament:assets
```

## Publishing

### Customizing the config

```bash
php artisan vendor:publish --tag=filament-changelog-config
```

### Customizing the views

```bash
php artisan vendor:publish --tag=filament-changelog-views
```

### Customizing the language files

```bash
php artisan vendor:publish --tag=filament-changelog-lang
```

## Laravel Boost

The package ships a Boost guideline and a `changelog` skill. Run `php artisan boost:install` after installing the package and select `van-ons/filament-changelog` when it asks which third-party guidelines and skills to install. Non-interactive installs use the `packages` list in `boost.json`:

```json
"packages": [
    "van-ons/filament-changelog"
]
```

The guideline tells AI agents to offer a changelog entry after every user-visible change. The `changelog` skill writes entries, catches up on changes since the last entry (`/changelog`), builds a first changelog from git history (`/changelog init`), and sets things up with `/changelog setup`:

- `/changelog setup release`: the release command in your deploy, see [Releasing](usage/releasing.md)
- `/changelog setup entry-check`: the [changelog entry check](usage/changelog-entry-check.md) on pull requests
- `/changelog setup widget`: the [dashboard widget](usage/dashboard-widget.md)

Without a part, it asks which to set up.
