# Writing style

## Audience

The client's staff who use the CMS (editors, content managers, client admins), plus what they see on their own website. Not developers. Every entry answers: what can I now do or see, and where?

## User-visible or not

Write an entry for:
- new or changed resources, pages, widgets, actions, fields, columns, filters, tabs, navigation and labels
- front-end pages and components the client manages or cares about
- emails and notifications, imports and exports
- permissions and roles (who can do what)
- speed-ups users notice (a slow list that's now fast)
- bugs users could hit in a released version

No entry for:
- refactors, tests, dependency/framework upgrades, CI, code style, dev tooling, AI guidelines
- migrations, indexes, queues, caching, logging, unless users see a result (then write the result)
- fixes for features that weren't released yet: fold them into that feature's entry
- security details: at most a generic line ("De beveiliging van … is verbeterd"), and only when the client should know
- reverted work, experiments, admin tools the client can't open

Unsure → it's a candidate; the user decides.

## Title

- The result for the user, not the task: "Pagina's inplannen", not "Scheduling feature added".
- Sentence case, ≤ ~6 words, no period, no type prefix ("Nieuw:"; the badge shows it), no emoji.

## Body

- 1–3 sentences, max ~60 words, present tense.
- Second person in the project's formality: Dutch `je` or `u` (never both), German `du` or `Sie`, English `you`.
- Start with what changed for the user, then where to find it or how to use it when that isn't obvious.
- Name UI exactly as the panel shows it, in **bold**, with paths like **Pagina's** → **Bewerken**. Take labels from the lang files and resource labels; don't paraphrase or translate them.
- Plain words. Leave out ticket keys, PR numbers, people, file/class/package names and jargon (migration, cache, queue, API, endpoint, refactor, Filament, Livewire, Inertia, database, deploy, config).
- Technical detail only when users must act, written as the action: "Log opnieuw in om …", "Vul bij **Instellingen** → **Integraties** je nieuwe sleutel in."
- Fixes: describe the now-correct behaviour, without blame or drama.
- Bullets only for launch and bundled entries: 4–8 short phrases.
- Links: a Markdown link in the text only when it really helps, e.g. to a manual. When the whole entry is about one screen (a new resource, a settings page), set `link` to that page or resource class instead of describing the path; most entries don't need either.
- No marketing language, exclamation marks or "we're happy to announce".

## Consistency

Before writing, compare the draft with the 5–8 newest entries and match:
- formality and person
- tense and sentence length
- title casing and punctuation
- how UI labels are formatted (bold, arrows)
- emoji (none, unless the existing entries use them)

When existing entries break a rule here, follow the entries, and mention it to the user once.

## Types

- `new`: something users couldn't do or see before.
- `improved`: an existing feature works better, faster or more clearly.
- `fixed`: something that didn't work as it should now does.

## Examples

| Source | Entry |
|---|---|
| `feat(ELX-620): add default page titles for overview pages` | `new` **Overview pages get a title automatically**: New overview pages now get a fitting page title right away. You can still change it under **SEO**. |
| `[ELX-601] Save page and blog changes as draft` | `new` **Wijzigingen eerst als concept**: Wijzigingen aan pagina's en blogberichten sla je nu eerst op als concept. Bezoekers zien ze pas als je op **Publiceren** klikt. |
| `fix(resources): guard missing featured image on establishment post` | `fixed` **Berichten zonder afbeelding openen weer**: Berichten van een vestiging zonder uitgelichte afbeelding openen weer zonder foutmelding. |
| `perf(fonts): preconnect p.typekit.net, drop unused font hints` | No entry. Only a bundled "De website laadt sneller" when the speed-up is noticeable. |
| `[ELX-589] Block unsafe URL schemes in button and link URLs` | No entry (security detail). |
| `chore: drop debug logging, stale vite entry, unused dep` | No entry. |

Bad → good:
- "Added scheduled publishing via a queued job." → "Je kunt een pagina nu op een later moment automatisch laten publiceren."
- "Fixed N+1 query on the properties table." → "De lijst met **Woningen** laadt nu een stuk sneller."
- "Nieuw: Pagina's inplannen!" → "Pagina's inplannen"
- "Bug opgelost waarbij afbeeldingen te groot werden getoond." → "Afbeeldingen in blogberichten worden weer op de juiste grootte getoond."
