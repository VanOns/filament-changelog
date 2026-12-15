<?php

namespace VanOns\FilamentChangelog;

use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\ServiceProvider;
use VanOns\FilamentChangelog\Console\MakeCommand;
use VanOns\FilamentChangelog\Console\ReleaseCommand;
use VanOns\FilamentChangelog\Console\ValidateCommand;

/**
 * Registers the config, views, translations, commands and stylesheet.
 */
class FilamentChangelogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            path: __DIR__ . '/../config/filament-changelog.php',
            key: 'filament-changelog'
        );

        // Scoped so the topbar button, user menu, page and widget share one read per request.
        $this->app->scoped(Changelog::class);
    }

    public function boot(): void
    {
        $this->publishes(
            paths: [
                __DIR__ . '/../config/filament-changelog.php' => config_path('filament-changelog.php'),
            ],
            groups: 'filament-changelog-config'
        );

        $this->loadViewsFrom(
            path: __DIR__ . '/../resources/views',
            namespace: 'filament-changelog'
        );

        $this->publishes(
            paths: [
                __DIR__ . '/../resources/views' => resource_path('views/vendor/filament-changelog'),
            ],
            groups: 'filament-changelog-views'
        );

        $this->loadTranslationsFrom(
            path: __DIR__ . '/../resources/lang',
            namespace: 'filament-changelog'
        );

        $this->publishes(
            paths: [
                __DIR__ . '/../resources/lang' => $this->app->langPath('vendor/filament-changelog'),
            ],
            groups: 'filament-changelog-lang'
        );

        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeCommand::class,
                ReleaseCommand::class,
                ValidateCommand::class,
            ]);

            AboutCommand::add('Filament Changelog', fn (): array => [
                'Enabled' => config('filament-changelog.enabled', true) ? 'yes' : 'no',
                'Path' => (string) config('filament-changelog.path'),
                'Types' => str_replace('`', '', Terms::describe(Terms::types())),
                'Categories' => str_replace('`', '', Terms::describe(Terms::categories())),
                'Scopes' => implode(', ', Terms::scopes()) ?: 'none',
                'Unreleased entries' => config('filament-changelog.show_unreleased') ? 'shown' : 'hidden',
            ]);
        }

        FilamentAsset::register([
            Css::make('filament-changelog', __DIR__ . '/../resources/css/filament-changelog.css'),
        ], 'van-ons/filament-changelog');
    }
}
