## Client changelog

This project keeps a changelog for the client's CMS users in `resources/changelog/`, one Markdown file per entry. Language: LANGUAGE. Formality: FORMALITY.

- After finishing a change that panel users or website visitors will notice (new or changed screens, fields, actions, labels, emails, front-end, or a bug they could hit), ask **once, at the end of the task**, whether to add an entry. Use AskUserQuestion with the full draft file as preview and the options Add / Add as highlight (big features only) / Skip. Never mid-task, never for internal changes (refactors, tests, dependencies, tooling, invisible fixes). Several visible changes → one question each (max 4) or one combined entry.
- File: `resources/changelog/YYYY-MM-DD-<slug>.md`, slug in the entry's language, ≤ 5 words.
- Frontmatter: `title` (double-quoted, sentence case, ≤ ~6 words, no period), `date` (`YYYY-MM-DD HH:MM`, now), `type` (`new` | `improved` | `fixed`), optional `highlight: true`, `image`, `version`, `refs` (ticket key, `"#<pr>"` or branch; internal).
- Body: 1–3 short sentences, present tense, FORMALITY. What users can now do or see and where; UI labels in **bold** exactly as the panel shows them (**Pagina's** → **Bewerken**). No ticket keys, names, file/class names or jargon; technical detail only as an action users must take.
- Match the tone of the newest entries. The entry goes into the same PR as the feature.
- When the `/changelog` skill is available, use `/changelog add`: it has the full rules.
