<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enabled
    |--------------------------------------------------------------------------
    |
    | Turns the changelog on or off in every panel: the page, the topbar
    | button, the user menu item and the widget. Per panel, use the plugin's
    | `enabled()` method instead.
    |
    */

    'enabled' => env('CHANGELOG_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Path
    |--------------------------------------------------------------------------
    |
    | The folder that holds the changelog entries: one Markdown file per
    | entry, with screenshots in an `images` subfolder. See the docs for the
    | entry format, or validate it with `php artisan changelog:validate`.
    |
    */

    'path' => resource_path('changelog'),

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Parsed entries are cached until a file in the folder changes. Set to
    | false to parse the entries on every request.
    |
    */

    'cache' => true,

    /*
    |--------------------------------------------------------------------------
    | Types
    |--------------------------------------------------------------------------
    |
    | The values an entry's `type` can have, in the order entries of the same
    | moment are listed. `color` is a Filament color (success, info, warning,
    | danger, gray, primary...). The label is `label` (a string or
    | translation key) when set, else the language files, else the key.
    |
    */

    'types' => [
        'new' => ['color' => 'success', 'icon' => 'heroicon-m-plus-circle'],
        'improved' => ['color' => 'info', 'icon' => 'heroicon-m-arrow-trending-up'],
        'fixed' => ['color' => 'gray', 'icon' => 'heroicon-m-wrench-screwdriver'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Categories
    |--------------------------------------------------------------------------
    |
    | Where a change happened. An entry's optional `category` takes one or
    | more of these, e.g. `category: [cms, website]`. Labels work as for the
    | types, e.g. 'emails' => ['label' => 'E-mails'].
    |
    */

    'categories' => [
        'cms' => [],
        'website' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    |
    | Who an entry is for, never shown. An entry's optional `scope` takes one
    | or more of these, e.g. `scope: [admin, branches]`. A panel picks the
    | scopes it shows with the plugin's `scope()` method; entries without a
    | scope show everywhere, and panels without scopes show every entry.
    |
    */

    'scopes' => [],

    /*
    |--------------------------------------------------------------------------
    | Unreleased entries
    |--------------------------------------------------------------------------
    |
    | Entries with `date: unreleased` get their date from
    | `php artisan changelog:release` when they go live. Until then they're
    | shown as "Not live yet" outside production, so they can be checked on
    | a test server, and hidden in production.
    |
    */

    'show_unreleased' => env('CHANGELOG_SHOW_UNRELEASED', env('APP_ENV', 'production') !== 'production'),

    /*
    |--------------------------------------------------------------------------
    | Permission
    |--------------------------------------------------------------------------
    |
    | The gate ability a user needs to open the changelog. Null allows every
    | user of the panel. A closure set with the plugin's `authorize()` method
    | takes precedence.
    |
    */

    'permission' => null,

    /*
    |--------------------------------------------------------------------------
    | Unread
    |--------------------------------------------------------------------------
    |
    | A dot on the topbar button shows there are entries the user hasn't seen.
    | The moment a user last opened the changelog is kept in the browser's
    | localStorage, so nothing is stored on the server. Users who never opened
    | it see the entries of the last `initial_days` days as new.
    |
    */

    'unread' => [
        'enabled' => true,
        'initial_days' => 30,
    ],

];
