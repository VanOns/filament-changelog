---
name: changelog
description: "Write and maintain a client-facing changelog for a Laravel/Filament app: short, plain-language entries for the client's CMS users (not developers), one Markdown file per entry in resources/changelog/, later listed on a Filament page by a package. Detects user-visible changes (Filament resources, pages, fields, actions, labels, front-end, emails) in the current work, branch, commits, merged PRs/MRs and releases, drafts each entry in the language, formality and style of the existing entries, and asks per change whether to add it. `init` builds the first changelog from git history, PRs and releases and installs a guideline so Claude offers an entry after every user-visible change. Uses only existing commands (git, gh, glab, MCP). Use when the user invokes /changelog, asks to add something to the changelog, wants release notes or a 'what's new' for the client, or wants a changelog set up. Not for a package's developer CHANGELOG.md or release-drafter notes."
argument-hint: "[init | add <description> | since <date|ref>]"
---

# /changelog

Keep a changelog the client's CMS users understand: what they can now do or see, in their own language, without technical detail. Each entry is one Markdown file in `resources/changelog/`. A package will later list them on a Filament page.

Modes:

| Arg | Flow |
|---|---|
| *(none)* | Detect → Candidates since the newest entry → **ask per change** → Write → Versions → Report |
| `since <date\|ref>` | Same, from a given date, tag or commit |
| `add <description>` | Detect → Draft one entry → **ask** → Write → Report. Without a description: the work just done in this conversation (the guideline flow) |
| `init` | Detect → Language + range → History → Cluster → Proposal → **pick** → 3 samples → **OK** → Write → Guideline → Report |

Skill files (resolve against the skill's base directory). Read `format.md` and `style.md` before drafting anything:
- `references/format.md`: the entry file contract, also the contract for the future package.
- `references/style.md`: what counts as user-visible, writing rules, examples.
- `references/guideline.md`: the template `init` installs into the project.

## 1. Detect (every mode)

- **Project rules win**: `CLAUDE.md` / `AGENTS.md` / `.ai/guidelines/*`, including an installed changelog guideline and its language/formality line.
- **Package repo** (`composer.json` `type` is `library`, or `src/` without `app/`) → stop. Its `CHANGELOG.md` is developer-facing. Never write to `CHANGELOG.md`.
- **Changelog package**: when `van-ons/filament-changelog` is in `composer.json`, the entries folder is its `path` config (default `resources/changelog/`), entries are checked with `php artisan changelog:validate`, and the guideline ships with the package. Below, `resources/changelog/` means that folder.
- **Entries**: list `resources/changelog/*.md`. Read the 5–8 newest by `date` as style samples. Collect refs: `grep -h '^refs:' resources/changelog/*.md`.
- **Repo**: `git remote get-url origin` (GitHub, GitLab or other), current branch, version tags (`git tag --sort=-v:refname --format='%(refname:short) %(creatordate:short)' | head`), commit style and ticket keys (`git log --oneline -30`).
- **UI labels**: the panel's lang files (e.g. `lang/<locale>/panel/*.php`), resource labels and navigation, so entries name things exactly as users see them.
- **Tools**: check what this mode needs (below).

### Tools

Use only existing commands. Check each one; don't assume it works:

| Need | Check | Lost without it |
|---|---|---|
| git (required for history) | `git rev-parse --is-inside-work-tree` | catch-up and init; only `add` still works |
| GitHub PRs + releases | origin on github.com, `command -v gh`, `gh auth status` | PR titles, descriptions and changed files; release notes. Git merge messages only |
| GitLab MRs | origin on GitLab, `command -v glab`, `glab auth status` | same as above |
| Ticket summaries | Atlassian MCP connected, ticket keys in the history | ticket wording; only commit/PR titles |
| Screenshots | chrome-devtools MCP connected | the user supplies images, or entries go without |
| Guideline rebuild | `laravel/boost` in `composer.json` and `vendor/` present | guideline is written, but not compiled into `CLAUDE.md`/`AGENTS.md` |
| Entry validation | changelog package installed and `vendor/` present | `changelog:validate`; check entries by hand against `format.md` |

When something the mode needs is missing or fails, tell the user which tool it is and what's lost (one line each). Then use AskUserQuestion with **Proceed without it** / **Stop, I'll set it up**, and name the setup command (e.g. `! gh auth login`). Ask once per run, with all missing tools in one question. Never install or log in to tools yourself. Missing git → only offer `add`.

## 2. Language & tone

1. Existing entries → their language, formality (Dutch `je` or `u`, German `du` or `Sie`) and style.
2. Else the installed guideline's language line.
3. Else ask with AskUserQuestion, in one question. Build the options from `APP_LOCALE` and the panel's lang folders, recommended first, e.g. "Nederlands (je)", "Nederlands (u)", "English".

Never mix languages in one changelog.

## 3. Catch-up (no arg, `since`)

1. No entries yet → suggest `/changelog init` and stop.
2. Range: the `since` arg, else the newest entry's `date` minus 7 days. The overlap catches PRs merged while that entry was in review. Add the current branch and uncommitted work (`git status --short`, `git diff`).
3. Collect groups with the History recipe (step 6). Drop groups whose refs are already in an entry. Also compare against the newest entries for the same feature under other wording.
4. Keep the user-visible ones (`style.md`). Merge parts of one feature (a PR plus follow-up fixes, several PRs on one ticket) into one candidate.
5. Draft each entry (step 7), then ask:
   - **≤ 8 candidates**: AskUserQuestion, max 4 per round, one question per candidate.
     - Question: an internal one-liner of what changed, e.g. `PR #391 · ELX-601 · Save page and blog changes as draft`.
     - Header: `Entry 1/5`.
     - Options: **Add** (preview: the full entry file), **Add as highlight** (big features only), **Skip**. The user can rewrite via notes.
   - **More**: first a numbered proposal in the init format (step 4), then draft the picks.
6. Write the picks (step 7), then stamp versions (step 8).

Changes skipped earlier come back when they're newer than the newest entry. That's expected; skip them again.

## 4. Init

1. Entries already exist → say so and suggest catch-up instead.
2. One AskUserQuestion round with at most 2 questions; skip what's already known:
   - language + formality (step 2)
   - range:
     - **Launch entry + everything after go-live** (recommended). Go-live is the first `v1.0.0`/`1.0.0` tag or the first release; show its date. No tags → ask for the go-live date via Other.
     - **Last 6 months**
     - **Full history, every feature**
3. Run the History recipe (step 6) over the range. Write large output to `/tmp/changelog-*.txt` and read it in parts.
4. Cluster:
   - Everything before go-live → **one launch entry** (`highlight: true`) with 4–8 bullets about the main things the client can do. Never dozens of entries for the initial build.
   - After go-live: one candidate per feature as the client experiences it. Fold follow-up fixes and prerequisite PRs into it. Fixes only when users could hit the bug in a released version.
   - Several small improvements in one area and month → one bundled entry with bullets ("Kleine verbeteringen aan **Pagina's**").
   - Ticket keys + Atlassian MCP → fetch summaries for the clustered candidates only. Ticket text often already uses the client's wording.
5. Proposal, then **stop and wait**:

```
## Changelog proposal · <project> · <language, formality> · <n> candidates from <n> PRs/commits
Range: <range> · sources: <git + gh | git only> · skipped as internal: <n> (ask to see them)

### Launch
1. ★ [new] <title> — "<first sentence of the draft>" · <date> · <version>
### 2026-10
2. ★ [new] <title> — "<…>" · 2026-10-14 · v2.12.0
3. [fixed] <title> — "<…>" · 2026-10-02
### 2026-09
...

★ suggested: 1–2, 5, 9
Reply with numbers, ranges or "★" (e.g. "★ + 7, 12"). Ask for details on any number.
```

   Newest month first, like the page. ★ marks at most ~10: the launch entry and the features the client will recognise.
6. Write **3 samples** from the picks (the launch entry, a new feature, and a fix if one was picked). Show them, then AskUserQuestion: **Looks good, write the rest** / **Change the tone** (via notes). Rewrite the samples until the user OKs them.
7. Write the rest (step 7).
8. Install the guideline. Changelog package installed → skip this step: the package ships the guideline through Boost (`php artisan boost:install` picks it up; tell the user if that hasn't run since installing the package). Otherwise fill `references/guideline.md` (replace `LANGUAGE` and `FORMALITY`, e.g. "Dutch" and "informal (je)"):
   - Boost project (`laravel/boost` in `composer.json`): write it to `.ai/guidelines/changelog.md`, then rebuild with the project's documented command (default `php artisan boost:install --guidelines`). No `vendor/` (e.g. a worktree) → tell the user to run it in the main checkout.
   - No Boost: append it to `CLAUDE.md`, or to `AGENTS.md` when that's the project's file.

## 5. Add (`add <description>`, and the guideline flow)

1. Detect (step 1; git is only needed for refs) and language (step 2).
2. Source: the description, else the work just done in this conversation plus `git status --short` and `git diff`.
3. Not user-visible (`style.md`) → say so in one line and don't ask.
4. Draft (step 7). Refs: the ticket key from the branch or commits, else the branch name (not when on `main`/`develop`).
5. AskUserQuestion: **Add** / **Add as highlight** (big features only) / **Skip**, with the full file as preview.
6. Write.

## 6. History recipe

The local branch can be behind. Run `git fetch --quiet` first; if it fails, say so and continue with local refs. Find the default branch with `git symbolic-ref --short refs/remotes/origin/HEAD`.

`<range>`: `HEAD origin/<default>` (the current branch plus the default branch), limited by `--since=<date>` or `^<ref>`. Without a limit, it covers everything.

**GitHub (`gh`)** is the main source when available:
```bash
gh pr list --state merged --limit 1000 --json number,title,mergedAt,headRefName \
  --jq '.[] | "#\(.number)\t\(.mergedAt[:16])\t\(.headRefName)\t\(.title)"'
gh pr view <n> --json title,body,files --jq '.title, .body, (.files[].path)'   # per candidate
gh release list --limit 50
gh release view <tag> --json body --jq .body
```
Raise `--limit` when the range has more PRs, and filter on `mergedAt` for the range. `mergedAt` is UTC; convert it to the app timezone.

**GitLab (`glab`)**: `glab mr list --merged --per-page 100`, `glab mr view <iid>`.

**git** is always used, for direct commits, local merges, tags, and as the fallback:
```bash
git log --merges --date=format-local:'%Y-%m-%d %H:%M' --format='%h | %cd | %s | %b' <range>   # source branch + title
git log --first-parent --no-merges --date=short --format='%h | %cd | %s' <range>              # commits made straight on the branch
git log --no-merges --format='%h %s' <merge>^1..<merge>^2                                     # what a merge brought in
git diff --stat <merge>^1 <merge>                                                               # files a merge changed
git tag --contains <sha> --sort=v:refname | head -1                                             # first release containing it
```

Merge messages in Van Ons repos:
- GitHub: `Merge pull request #383 from VanOns/feature/ELX-610`, with the PR title in the body.
- GitLab: `Merge branch 'fix/x' into 'develop'`, with the title in the body and `See merge request …!2209`.
- Local: `Merge branch 'feature/x'`, `Merge remote-tracking branch 'origin/x'`.

Group and filter:
- One group per PR/MR or feature branch. The same branch merged several times is one group. Loose commits group by ticket key (`[ELX-601]`, `feat(ELX-610):`, branch `feature/ELX-610`) or squash PR number (`(#123)`).
- **Skip bundle and sync merges**: source branch `main`, `master`, `develop`, `staging` or `release/*`. Examples: PR `release/2.14.0` "Release 2.14.0", `Merge branch 'main' into feature/…`. Their features have their own merges.
- **Internal**:
  - conventional types `chore`, `refactor`, `test`, `style`, `ci`, `build`, `docs`
  - dependabot bumps
  - changes only in tests, lock files, CI, tooling, `.ai/`, `.claude/`, seeders or factories

  Count these; don't list them.
- **Likely visible**: changes in `app/Filament`, `resources/views`, `resources/js`/`css`, `lang/`, `routes/`, `app/Http`, `app/Livewire`, `app/Mail`, `app/Notifications`. When the title doesn't say, check `git diff --stat` or the PR's files.
- Refs per group: ticket keys, `#<pr>` / `!<mr>`, branch name.
- Date: merge time (`mergedAt` or the merge commit).
- Version: the first version tag containing the merge, only in projects that tag releases. For big histories, map by tag date and check doubtful ones with `git tag --contains`.

## 7. Write

Per `format.md` and `style.md`:
1. File: `resources/changelog/<YYYY-MM-DD>-<slug>.md`. Create the folder on the first write. Date and time: the merge time for history, now for current work.
2. Check the draft against the newest entries (style.md, Consistency) and the UI labels against the lang files.
3. Fields:
   - `refs`: always, when known.
   - `version`: when a tag contains the change.
   - `highlight`: only when picked.
   - `image`: only when the user supplies one, or approves a chrome-devtools screenshot. Never invent paths.
4. Changelog package installed → run `php artisan changelog:validate` and fix every error.
5. Never commit. The entry ships in the same PR as the feature.

## 8. Versions (projects that tag releases)

For entries without `version`:
1. Find the commit that added the file: `git log --diff-filter=A --format=%h -1 -- <file>`.
2. Find the first release containing it: `git tag --contains <sha> --sort=v:refname | head -1`.
3. Found → add `version:` to the frontmatter. Not committed yet, or no tag yet → leave it.

## 9. Report

Keep it short:
- entries written (file, type, title) and how many were skipped
- versions stamped
- tools missing this run and what that left out
- guideline installed and rebuilt (init)
- next steps: commit the entries with the feature PR, and run `/changelog` before each release to catch work done without Claude
