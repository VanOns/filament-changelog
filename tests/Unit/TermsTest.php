<?php

use VanOns\FilamentChangelog\Terms;

it('labels a term from its config label, else the language files, else its key', function () {
    config(['filament-changelog.types' => [
        'new' => ['label' => 'Brand new'],
        'fixed' => [],
        'performance-boost' => [],
    ]]);

    expect(array_map(fn (array $term): string => $term['label'], Terms::types()))->toBe([
        'new' => 'Brand new',
        'fixed' => 'Fixed',
        'performance-boost' => 'Performance Boost',
    ]);
});

it('translates the labels from the language files', function () {
    app()->setLocale('nl');

    expect(Terms::type('fixed')['label'])->not->toBe('Fixed')
        ->and(Terms::type('fixed')['label'])->toBe(__('filament-changelog::changelog.types.fixed'));
});

it('falls back to a gray term without an icon for an unknown key', function () {
    expect(Terms::type('removed'))->toBe(['label' => 'Removed', 'color' => 'gray', 'icon' => null])
        ->and(Terms::category('mobile-app'))->toBe(['label' => 'Mobile App', 'color' => 'gray', 'icon' => null]);
});

it('orders unknown types last', function () {
    expect(Terms::rank('new'))->toBe(0)
        ->and(Terms::rank('fixed'))->toBe(2)
        ->and(Terms::rank('removed'))->toBe(PHP_INT_MAX);
});
