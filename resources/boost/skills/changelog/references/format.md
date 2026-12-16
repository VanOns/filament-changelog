# Entry format

One Markdown file per entry, the format the `van-ons/filament-changelog` package reads. Check entries with `php artisan changelog:validate`.

## Location

```
resources/changelog/
├ tekst-zoeken.md                      (unreleased)
├ 2026-10-22-paginas-inplannen.md
├ 2026-10-14-wijzigingen-als-concept.md
└ images/
   └ paginas-inplannen.webp
```

- File name: `<YYYY-MM-DD>-<slug>.md`. The date part equals the entry's `date`.
- Unreleased entries (`date: unreleased`) are named `<slug>.md`. `php artisan changelog:release` sets the date and renames the file.
- Slug: kebab-case, ASCII, in the entry's language, ≤ 5 words, no ticket keys.
- Only `*.md` files directly in the folder are entries. Images go in `images/`.

## File

```markdown
---
title: "Pagina's inplannen"
date: 2026-10-22 14:30
type: new
category: cms
version: v2.9.1
highlight: true
image: images/paginas-inplannen.webp
refs: [ELX-620, "#383", feature/ELX-620]
---
Je kunt een pagina nu op een later moment automatisch laten publiceren. Kies bij **Publicatiedatum** een datum en tijd.
```

| Key | Required | Value |
|---|---|---|
| `title` | yes | Double-quoted string (escape `"` as `\"`). Sentence case, ≤ ~6 words, no period. |
| `date` | yes | `YYYY-MM-DD HH:MM`, 24h, app timezone. Always include the time: YAML reads a bare date as a timestamp. Or `unreleased` when the change isn't live yet: the release sets the date. A date in the future hides the entry until that moment. |
| `type` | yes | One of the configured types (`types` in the config). By default `new` \| `improved` \| `fixed`. |
| `category` | no | Where the change happened: one or a list of the configured categories (`categories` in the config), e.g. `website` or `[cms, website]`. By default `cms` and `website`. |
| `scope` | no | Who the entry is for: one or a list of the configured scopes (`scopes` in the config), e.g. `branches` or `[admin, branches]`. Never shown. A panel shows the entries with one of the scopes its plugin's `scope()` returns, plus the entries without a scope; a panel without `scope()` shows every entry. Leave it out when everyone should see the entry. |
| `version` | no | Release tag that contains the entry, e.g. `v2.9.1`. Only in projects that tag releases. Quote it when it looks like a number (`"2.1"`). |
| `highlight` | no | `true` for big features; they stand out on the page. About one per month at most. Omit when false. |
| `image` | no | One path inside `images/`, relative to `resources/changelog/`, e.g. `images/name.webp`, or a list: `[images/list.webp, images/edit.webp]`. PNG, JPG, GIF, WebP or AVIF (no SVG). One image is shown full width, several in a strip you can swipe through. A click opens an image full size. The title is the alt text. |
| `link` | no | Only when the entry is about one specific screen: a **View** button to it. A Filament page or resource class (`App\Filament\Resources\PageResource`, resolved in the current panel and tenant), a path (`/admin/pages`) or an `https://` URL (opens in a new tab). Most entries don't need one. |
| `refs` | no | Internal: ticket keys, `"#<pr>"`, `"!<mr>"`, branch name. Used for dedupe, never shown. Quote values starting with `#` or `!`. |

No other keys.

## Order

Unreleased entries first, then newest `date` first. Same date and time: `highlight` first, then the types in the config order (by default `new`, `improved`, `fixed`), then file name. To reorder entries on one day, change their times.

## Body

- Markdown subset: paragraphs, **bold**, bullet lists, links. No headings, HTML, tables, code or inline images (use `image`).
- 1–3 sentences. Bullets only for launch and bundled entries.
- A Markdown link (`[help page](https://…)`) when it helps the reader, e.g. to a manual or help page. For the screen the entry is about, use `link` instead.
- One language for all entries of a project.

## Grouping (package)

By `version` when entries have one, else by day. Unreleased entries get a "Not live yet" group, shown outside production only.
