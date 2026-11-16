# Filament Changelog

`van-ons/filament-changelog` shows a changelog for the client's CMS users on a "What's new" page in the Filament panel, opened from a button left of the user menu that shows a dot for unread entries. A sidebar item, user menu item and dashboard widget are optional. Entries are Markdown files in `resources/changelog/` (config `filament-changelog.path`), one file per entry. Run `php artisan changelog:validate` after writing entries. `php artisan changelog:release` dates unreleased entries when they go live; to add it to the production deploy, use the `changelog` skill's `setup` mode (`/changelog setup release`).

## Writing entries

- After finishing a change that panel users or website visitors will notice (new or changed screens, fields, actions, labels, emails, front-end, or a bug they could hit), ask **once, at the end of the task**, whether to add an entry. Use AskUserQuestion with the full draft file as preview and the options Add / Add as highlight (big features only) / Skip. Never mid-task, never for internal changes (refactors, tests, dependencies, tooling, invisible fixes). Several visible changes → one question each (max 4) or one combined entry.
- File: `resources/changelog/YYYY-MM-DD-slug.md` with `date` now (`YYYY-MM-DD HH:MM`). When the project dates entries on release (`changelog:release` in its deploy workflow or project rules, or an entry with `date: unreleased` exists): `resources/changelog/slug.md` with `date: unreleased`. Slug in the entry's language, ≤ 5 words.
- Frontmatter: `title` (double-quoted, sentence case, ≤ ~6 words, no period), `date`, `type` (`new`, `improved` or `fixed`, or the project's own types in `config/filament-changelog.php`), optional `category`, `scope`, `highlight: true`, `image` (`images/name.webp`, or a list), `link` (only when the entry is about one screen: its Filament page or resource class, e.g. `App\Filament\Resources\PageResource`), `version`, `refs` (ticket key, `"#pr"` or branch; internal, never shown).
- Available in this project: types {{ \VanOns\FilamentChangelog\Terms::describe(\VanOns\FilamentChangelog\Terms::types()) }}; categories {{ \VanOns\FilamentChangelog\Terms::describe(\VanOns\FilamentChangelog\Terms::categories()) }}. Use only these. They were read when these guidelines were generated; `php artisan about --only=filament_changelog` shows the current ones.
- Category: where users notice the change, one or a list of the available categories. Changes in `app/Filament` → `cms`; front-end views, JS, CSS and routes → `website`; both → `[cms, website]`. A project's own categories: go by their name and label (e.g. `emails` for mails and notifications). Use them the way the existing entries do. Leave it out when none fits.
@if (\VanOns\FilamentChangelog\Terms::scopes() !== [])
- Scope: who the entry is for, one or a list of: {{ implode(', ', \VanOns\FilamentChangelog\Terms::scopes()) }}. Entries without a scope show everywhere; a panel's plugin `->scope(...)` in its panel provider says which scopes it shows, and a panel without it shows every entry. Work out who notices the change from the files it touches (the folders and resources each panel discovers or registers, a permission a `scope()` closure checks). Everyone notices it → leave it out; only some users → their scopes, so a change only admins see needs the admin scope. Not sure → ask in the same AskUserQuestion as the entry, with the scopes and **Everyone** as options.
@endif
- Body: 1–3 short sentences, present tense. A Markdown link only when it really helps (e.g. to a manual). What users can now do or see and where; UI labels in **bold** exactly as the panel shows them. No ticket keys, names, file/class names or jargon; technical detail only as an action users must take.
- Language and formality: match the existing entries. When there are none, ask the user.
- The entry goes into the same PR as the feature. With the `changelog` skill available, use it: it has the full format, style rules, the `init` and catch-up flows, and `setup` to date entries on release, check pull requests for an entry and add the dashboard widget.

## Panel setup

```php
use VanOns\FilamentChangelog\FilamentChangelogPlugin;

$panel->plugins([
    FilamentChangelogPlugin::make()
        // Optional: ->navigation(), ->userMenuItem(), ->dashboardWidget(), ->topbarButton(false), ->scope('branches')
        ->dashboardWidget(),
]);
```
