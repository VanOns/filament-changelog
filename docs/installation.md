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

The guideline tells AI agents to offer a changelog entry after every user-visible change. The `changelog` skill writes entries, catches up on changes since the last entry (`/changelog`), builds a first changelog from git history (`/changelog init`), and adds the release command to your deploy and, if you want, the [changelog entry check](changelog-entry-check.md) on pull requests (`/changelog setup`, see [Releasing](releasing.md)).
