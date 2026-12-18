---
name: changelog
description: "Write and maintain a client-facing changelog for a Laravel/Filament app: short, plain-language entries for the client's CMS users (not developers), one Markdown file per entry in resources/changelog/, later listed on a Filament page by a package. Detects user-visible changes (Filament resources, pages, fields, actions, labels, front-end, emails) in the current work, branch, commits, merged PRs/MRs and releases, drafts each entry in the language, formality and style of the existing entries, and asks per change whether to add it. `init` builds the first changelog from git history, PRs and releases and installs a guideline so Claude offers an entry after every user-visible change. `setup` sets up, one or both: `setup release` puts `php artisan changelog:release` in the project's production deploy (or a manual release routine), so entries get their date when they go live; `setup entry-check` adds a GitHub Actions check that pull requests changing what users see come with an entry; `setup widget` puts the latest changes widget on the dashboard. Uses only existing commands (git, gh, glab, MCP). Use when the user invokes /changelog, asks to add something to the changelog, wants release notes or a 'what's new' for the client, wants a changelog set up, wants changelog entries dated on release or the release command added to a deploy workflow, wants pull requests checked for a changelog entry, or wants the changelog widget on the dashboard. Not for a package's developer CHANGELOG.md or release-drafter notes."
argument-hint: "[init | add <description> | since <date|ref> | setup [release | entry-check | widget]]"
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
| `setup [release \| entry-check \| widget]` | Detect → **pick parts** (no part given) → Release: **ask where** → Apply → Record · Entry check: **block or warn** → Write · Widget: **ask position** → Add → Report (step 10). Changes no entries |

Skill files (resolve against the skill's base directory). Read `format.md` and `style.md` before drafting anything:
- `references/format.md`: the entry file contract, as the package reads it.
- `references/style.md`: what counts as user-visible, writing rules, examples.
- `references/guideline.md`: the template `init` installs into the project.

## 1. Detect (every mode)

- **Project rules win**: `CLAUDE.md` / `AGENTS.md` / `.ai/guidelines/*`, including an installed changelog guideline and its language/formality line.
- **Package repo** (`composer.json` `type` is `library`, or `src/` without `app/`) → stop. Its `CHANGELOG.md` is developer-facing. Never write to `CHANGELOG.md`.
- **Changelog package**: when `van-ons/filament-changelog` is in `composer.json`, the entries folder is its `path` config (default `resources/changelog/`), entries are checked with `php artisan changelog:validate`, and the guideline ships with the package. Below, `resources/changelog/` means that folder.
- **Release flow**: the project dates entries on release when `changelog:release` appears in `.github/workflows/*`, `.gitlab-ci.yml`, deploy scripts or the project rules, or an entry has `date: unreleased`. Not clear → ask once with AskUserQuestion: **Date on release** (entries get `date: unreleased`) / **Date when writing**. Never write `unreleased` in a project without a release step: production hides those entries.
- **Entries**: list `resources/changelog/*.md`. Read the 5–8 newest by `date` as style samples, and note which `category` they use for which kind of change.
- **Types, categories and scopes**: `php artisan about --only=filament_changelog` lists the ones the app uses, with their labels. Use only these. Without `vendor/`: the `types`, `categories` and `scopes` keys in `config/filament-changelog.php`, else the package defaults (types `new`, `improved`, `fixed`; categories `cms`, `website`; no scopes). Collect refs: `grep -h '^refs:' resources/changelog/*.md`.
- **Scopes** (only when the project has them): find which panel shows which scopes with `grep -rn -- '->scope(' app/Providers`, and which folders and resources each of those panels discovers or registers. A closure there shows what it depends on, e.g. a permission.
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
2. Range: the `since` arg, else the newest dated entry's `date` minus 7 days. The overlap catches PRs merged while that entry was in review. Add the current branch and uncommitted work (`git status --short`, `git diff`).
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
1. File: `resources/changelog/<YYYY-MM-DD>-<slug>.md`. Create the folder on the first write. Date and time: the merge time for history that's live, now for current work. Release flow (step 1): current work and changes not live yet get `date: unreleased` and `<slug>.md`; the release adds the date.
2. Check the draft against the newest entries (style.md, Consistency) and the UI labels against the lang files.
3. Fields:
   - `refs`: always, when known.
   - `category`: where users notice the change, from the configured categories (`categories` in `config/filament-changelog.php`, by default `cms` and `website`). Changes in `app/Filament` → `cms`; front-end views, JS, CSS and routes → `website`; both → a list. A project's own categories: go by their name and label (e.g. `emails` for `app/Mail`, `app/Notifications` and mail views). Use them the way the existing entries do: the same kind of change gets the same category. Leave it out when none fits.
   - `scope`: only in projects with scopes. Who notices the change: the scopes of the panels or users that see it, from the files it touches (step 1, Scopes). Leave it out when everyone notices it: entries without a scope show everywhere, so a change only admins see needs its admin scope. Not sure → ask in the same AskUserQuestion as the entry, with the scopes and **Everyone** as options.
   - `type`: one of the configured types (by default `new`, `improved`, `fixed`).
   - `version`: when a tag contains the change.
   - `highlight`: only when picked.
   - `image`: only when the user supplies one, or approves a chrome-devtools screenshot. Never invent paths.
   - `link`: only when the entry is about one specific screen, as the Filament page or resource class (e.g. `App\Filament\Resources\PageResource`); it becomes a **View** button and works per panel and tenant. Not for entries about several screens or about behaviour.
4. Changelog package installed → run `php artisan changelog:validate` and fix every error.
5. Never commit. The entry ships in the same PR as the feature.

## 8. Versions (projects that tag releases)

For dated entries without `version` (unreleased entries get it from `changelog:release --tag=<tag>`):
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

## 10. Setup

Three parts, each on its own or together:

- **Release** (`setup release`): `php artisan changelog:release`, so entries written as `date: unreleased` get their date when they go live. Setups and snippets: the package's `docs/usage/releasing.md` (`vendor/van-ons/filament-changelog/docs/usage/releasing.md`, else https://github.com/VanOns/filament-changelog/blob/main/docs/usage/releasing.md). Setup numbers below refer to it.
- **Entry check** (`setup entry-check`): a GitHub Actions check that pull requests changing what users see come with an entry, from `docs/usage/changelog-entry-check.md` in the same place.
- **Widget** (`setup widget`): the latest changes widget on the dashboard, from `docs/usage/dashboard-widget.md` in the same place.

Read the doc of each chosen part first.

### Detect

- **Package**: `van-ons/filament-changelog` in `composer.json`, else stop and suggest installing it. Release part: `php artisan changelog:release --dry-run` fails with "not defined" → the installed version is too old. Tell the user to update the package before the next deploy; the deploy step fails without it.
- **Release already set up**: `grep -rn "changelog:release" .github/workflows .gitlab-ci.yml deploy.php Envoy.blade.php .ai/guidelines CLAUDE.md AGENTS.md`. Found → say where and skip the release part, unless the user wants to change it.
- **Deploy workflows**:
  - GitHub Actions, per file in `.github/workflows/`: `name`, trigger (`on:`), target (production, staging or development, from the name, `environment:` or branch), and how it deploys: **in the runner** (`composer install`, then rsync, scp or an artifact) or **on the server** (SSH with `git pull`, a Forge/Ploi/Envoyer webhook, Deployer).
  - GitLab CI: `.gitlab-ci.yml` jobs in a deploy stage or with an `environment:`.
  - Outside CI: `deploy.php` (Deployer), `Envoy.blade.php`.
- **Branches**: default branch, `develop`, version tags, GitHub releases (`gh release list --limit 5`).
- **Timezone**: `timezone` in `config/app.php`. Read from the `.env` → the CI step needs `APP_TIMEZONE`.
- **Entry check**: only for GitHub repos (origin on github.com). Already there when `grep -rlE "changelog-entry-check|resources/changelog" .github/workflows` finds a pull request workflow. Note which user-facing paths exist: `app/Filament`, `app/Livewire`, `app/Mail`, `app/Notifications`, `resources/views`, `resources/js`, `resources/css`, `lang`.
- **Widget**: panel providers with `FilamentChangelogPlugin::make()` (`grep -rln "FilamentChangelogPlugin" app/Providers`). Already there when the plugin call has `->dashboardWidget()` or `LatestChangesWidget` appears in `app/`. Per panel: its dashboard page (a class extending `Filament\Pages\Dashboard` that overrides `getWidgets()` is a custom dashboard), `discoverWidgets()` paths, and the dashboard's widgets with their `$sort`.
- **Branch protection** (GitHub, `gh` available): `gh api repos/{owner}/{repo}/rules/branches/<branch>` and `gh api repos/{owner}/{repo}/branches/<branch>/protection` (404 = not protected). Without `gh`, mention it as something to check.

### Choose parts

- `setup release` or `setup entry-check` → only that part.
- `setup` alone → AskUserQuestion with multiSelect: "What do you want to set up?"
  - **Release dates on deploy**: entries get their date when they go live.
  - **Changelog entry check on pull requests**: only for GitHub repos; leave the option out otherwise.
  - **Dashboard widget**: the latest changes on the dashboard.

  Say in an option's description when that part is already set up, and where.
- Run the chosen parts in this order: Release (ask, apply, record), Entry check, Widget. One Report at the end.

### Release: ask

Always ask before changing anything: one AskUserQuestion, recommended option first, each option's preview showing the steps it adds in the file's style.

- **Production deploy found**: "Where should changelog entries get their date?" One option per production deploy (max 3), e.g. `production-deploy.yml · manual dispatch · builds in the runner`, plus **Manually**. Recommend the production workflow that builds in the runner. Leave out staging and development deploys: they'd date entries before they're live.
- **No production deploy found** (no deploy workflows, or only staging and development): "No production deploy found. How does this project go live?"
  - **Manually (Recommended)**: the easiest. Run the command right before going live, no CI changes (setup 2, or 3 with a release branch).
  - **Host deploys on push**: Forge, Ploi, Envoyer. A separate workflow on the production branch (setup 5).
  - **Publishing a GitHub release**: only when the repo has releases (setup 6).
  - GitLab project → **GitLab CI deploy job** (setup 7) instead of the GitHub options.
- Both questions: say in the question that the user can type their own answer under **Other**, e.g. the workflow file that deploys to production or how they go live.
- **Own answer**:
  - Names a workflow or job → read it and treat it as a found production deploy (Apply).
  - Describes the flow → pick the closest setup, explain it in one or two sentences, and confirm with AskUserQuestion before applying.
  - Fits no setup → suggest **Manually** and explain why.
- Going live is simply merging, without waiting → suggest keeping dates when writing (setup 1), and go to the next part.

### Release: apply

- Put the release step in the part that runs in the CI runner, never in the server's post-deploy commands (an SSH block, a Forge/Ploi deploy script): the server can't commit, so every deploy would date the entries again.
- Use the PHP binary of where the step runs: `php` in the runner (set up by setup-php), even when the server part calls `php8.5`.
- **Workflow that deploys from the runner** (setup 4): the release step right after `composer install` and before the asset build, pushing in that same step so a failed push stops the deploy. Push without pulling first: a pull would deploy commits nobody tested. Add `contents: write` to `permissions`, merged into an existing block.
- **Workflow that deploys on the server**: a `changelog` job that sets up PHP, runs `composer install`, releases and pushes, with `needs: changelog` on the deploy job. The deploy must then take the branch head, not `${{ github.sha }}`. Check that, and say so when it pins the SHA.
- **Separate workflow** (setups 5 and 6): `.github/workflows/changelog-release.yml`. Copy the PHP version and Composer auth (secret names) from the project's other workflows.
- **GitLab** (setup 7): the lines go in the deploy job's `script`. The user creates the `CHANGELOG_PUSH_TOKEN` project access token.
- **Manually**: no CI changes.
- Match the file: step names (emoji included), pinned action SHAs, env vars like `PHP_VERSION`. The bot's commit message follows the repo's style (`git log --oneline -15`).
- Timezone from the `.env` → add `APP_TIMEZONE` to the release step's `env`.
- Check: the workflow YAML parses (`yq`, or `symfony/yaml` from `vendor/`) and `php artisan changelog:release --dry-run` runs.
- Never commit, and never change repository settings, secrets or tokens.

### Release: record

Write the flow down, so new entries get `date: unreleased` (step 1, Release flow):

```markdown
## Changelog release

Changelog entries are dated on release: write new entries as `resources/changelog/<slug>.md` with `date: unreleased`. <WHEN>
```

`<WHEN>`: for a workflow, "`php artisan changelog:release` runs in `<file>` when deploying to production." For manual, "Before going live, run `php artisan changelog:release` and commit the result."

Boost project → `.ai/guidelines/changelog-release.md`, then rebuild with the project's documented command (default `php artisan boost:install --guidelines`). No Boost → append to `CLAUDE.md`, or `AGENTS.md` when that's the project's file.

### Entry check

GitHub repos only. Already there → say where and skip, unless the user wants to change it. Otherwise ask with AskUserQuestion: "Should the changelog entry check block pull requests without an entry, or only warn?" Options: **Block the pull request** / **Only warn**. Preview: the workflow with this project's paths.

Then write `.github/workflows/changelog-entry-check.yml` from the doc:
- `USER_FACING`: only the paths that exist in this project, plus project-specific ones users notice.
- `BLOCK`: `true` to block, `false` to warn.
- Entries dated on release (this setup or step 1) → add the "Entries dated on release" extra.
- Same style rules as Release: apply: step names, pinned action SHAs.
- Tell the user to create the `no-changelog` label (`gh label create no-changelog --description "No changelog entry needed"`) and, to block merging, to make **Changelog entry** a required check. Don't do either yourself.

### Widget

- No panel registers the plugin → say so (README, Usage) and skip this part. Already there → say where and skip, unless the user wants to change it.
- Several panels with the plugin → first ask which ones (multiSelect).
- Ask with AskUserQuestion: "Where on the dashboard should the latest changes widget go?" Options: **After the other widgets, half width (Recommended)** / **First, full width** / **Last, full width**. Say the user can type their own answer under **Other**, e.g. another number of entries. Preview: the code it adds.
- Apply:
  - Recommended spot on Filament's dashboard → add `->dashboardWidget()` to the plugin call.
  - Custom dashboard that overrides `getWidgets()` → add the widget class to that list instead.
  - Other position, width or number → `app/Filament/Widgets/LatestChanges.php` extending `LatestChangesWidget`, with `$sort` (first: lower than the lowest sort on the dashboard; last: higher than the highest), `$columnSpan` and `$limit`. The panel's `discoverWidgets()` picks it up when it covers that folder; otherwise register it in `->widgets([...])` or the custom dashboard. Another panel discovering the same folder shows it too: say so.
  - Never `->dashboardWidget()` together with a registered widget class: the widget would show twice.
- Check: `php -l` on changed files and `php artisan about` runs.

### Report

- the parts set up, the files changed, and where the steps run
- entry check: blocks or warns, plus the label and required check still to do
- widget: the panel(s), where it shows and how it was added
- what the user still has to do: update the package (when the command was missing), a bypass for a protected branch, the GitLab push token, merging `main` back into `develop`
- the first production deploy is the real test: check the bot's commit and the dates on the live site
- manual: the exact commands to run before going live
