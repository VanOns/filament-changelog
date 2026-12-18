# Releasing

An entry's `date` is shown as the moment the change went live. When there's time between writing a change and taking it live, for example a week of review and testing, a date set while writing is wrong by then. It also hides the change from the unread dot for users who opened the changelog in between.

For those projects, write new entries as unreleased and let the release set the date:

```markdown
---
title: "Pagina's inplannen"
date: unreleased
type: new
---
Je kunt een pagina nu op een later moment automatisch laten publiceren.
```

Name the file `<slug>.md`, without a date, e.g. `resources/changelog/paginas-inplannen.md`. `php artisan changelog:make "Pagina's inplannen" -u` (or `--unreleased`) creates it for you.

## The command

```bash
php artisan changelog:release
```

Every valid unreleased entry gets the current date and time in the app timezone, and its file is renamed to `<YYYY-MM-DD>-<slug>.md`. Entries that are already dated aren't touched, and running it again with nothing to release does nothing. A missing entries folder counts as nothing to release, so a project without entries doesn't fail its deploy.

| Option | |
|---|---|
| `--tag=v2.9.1` | Also set `version`, for projects that tag releases. The page groups entries by version. |
| `--dry-run` | List what would be released without changing files. |
| `--path=` | Another entries folder than the configured `path`. |
| `--strict` | Fail when the entries folder doesn't exist. `changelog:validate` has it too. |

Invalid unreleased entries are skipped with a warning, so a typo never blocks a deploy. `php artisan changelog:validate` reports them.

## Where unreleased entries show

Outside production, unreleased entries are shown at the top of the page, under **Not live yet**, so they can be checked on a test server. In production they're hidden until they're released. They never trigger the unread dot. To change this, set [`show_unreleased`](../configuration.md#unreleased-entries) in the config or `CHANGELOG_SHOW_UNRELEASED` in the `.env`.

## Setups

The rule for every setup: **run the command once per release, and commit the result.** Pick the one that fits how your project goes live.

With the package's Boost skill installed, `/changelog setup release` in Claude Code detects how the project goes live, asks which setup to use and adds it. `/changelog setup` without a part also offers the [changelog entry check](changelog-entry-check.md), which makes sure pull requests come with an entry.

### 1. Date when writing

When merging means going live, skip all of this: keep writing `date` as the current time and name the file `<YYYY-MM-DD>-<slug>.md`.

### 2. Manually

Right before going live:

```bash
php artisan changelog:release
git add -A resources/changelog
git commit -m "Release changelog entries"
```

Then deploy as usual. Works with any host and any CI. If you tag releases, add `--tag=v2.9.1` and tag the commit after it.

### 3. On a release branch

With a release branch or a release pull request (e.g. `release/2.14.0` or `develop` into `main`), make the release the last commit on that branch, right before merging:

```bash
git switch release/2.14.0
php artisan changelog:release --tag=v2.14.0
git add -A resources/changelog
git commit -m "Release changelog entries"
git push
```

### 4. In a GitHub Actions deploy workflow

When a GitHub Actions workflow builds and deploys the site, release in that workflow, before the build. The dates are pushed before anything is deployed: when the push fails, the deploy stops, so the site never has dates that aren't in the repository.

```yaml
permissions:
  contents: write

jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v7

      # ... set up PHP and run composer install ...

      - name: Release changelog entries
        env:
          BRANCH: ${{ github.ref_name }}
        run: |
          php artisan changelog:release
          git add -A resources/changelog
          git diff --cached --quiet && exit 0
          git config user.name "github-actions[bot]"
          git config user.email "41898094+github-actions[bot]@users.noreply.github.com"
          git commit -m "Release changelog entries"
          git push origin "HEAD:$BRANCH"

      # ... build assets and deploy ...
```

The push doesn't pull first: that would deploy commits pushed while the deploy was starting. When the branch moved in the meantime, the push fails; run the deploy again. When the deploy fails after the push, the entries keep that moment as their date.

A push with the default `GITHUB_TOKEN` doesn't start other workflows, so this doesn't trigger another deploy.

### 5. In GitHub Actions on a push to the production branch

When Forge, Ploi, Envoyer or another host deploys on a push, run a separate workflow on the production branch:

```yaml
name: Release changelog

on:
  push:
    branches: [main]

permissions:
  contents: write

jobs:
  release:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v7

      - uses: shivammathur/setup-php@v2
        with:
          php-version: "8.4"

      # Only needed for private packages:
      # - run: composer config github-oauth.github.com ${{ secrets.COMPOSER_TOKEN }}

      - run: composer install --no-dev --no-interaction --no-progress --prefer-dist

      - name: Release changelog entries
        run: |
          php artisan changelog:release
          git add -A resources/changelog
          git diff --cached --quiet && exit 0
          git config user.name "github-actions[bot]"
          git config user.email "41898094+github-actions[bot]@users.noreply.github.com"
          git commit -m "Release changelog entries"
          git push
```

The host deploys twice: once for the merge, with the new entries still hidden in production, and once a minute later for the release commit, with the entries dated.

### 6. In GitHub Actions on a published release

When you go live by publishing a GitHub release, date the entries with the release's tag:

```yaml
on:
  release:
    types: [published]

permissions:
  contents: write

jobs:
  release:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v7
        with:
          ref: ${{ github.event.repository.default_branch }}

      # ... set up PHP and run composer install, as in setup 5 ...

      - name: Release changelog entries
        env:
          TAG: ${{ github.event.release.tag_name }}
        run: |
          php artisan changelog:release --tag="$TAG"
          git add -A resources/changelog
          git diff --cached --quiet && exit 0
          git config user.name "github-actions[bot]"
          git config user.email "41898094+github-actions[bot]@users.noreply.github.com"
          git commit -m "Release changelog entries"
          git push
```

Pass the tag in through `env` instead of writing `${{ ... }}` in the script: GitHub pastes an expression into the script as is, so a tag name with shell syntax in it would run as a command. The tag points to the commit before the release commit. Use this when you deploy from the branch. When you deploy the tag itself, release before tagging (setup 2 or 3).

### 7. In GitLab CI

Same idea as setup 4: in the deploy job, after `composer install` and before the build, add:

```yaml
    - php artisan changelog:release
    - git add -A resources/changelog
    - |
      if ! git diff --cached --quiet; then
        git -c user.name="Changelog" -c user.email="changelog@example.com" commit -m "Release changelog entries"
        git push -o ci.skip "https://oauth2:${CHANGELOG_PUSH_TOKEN}@${CI_SERVER_HOST}/${CI_PROJECT_PATH}.git" "HEAD:${CI_COMMIT_BRANCH}"
      fi
```

`CI_JOB_TOKEN` can't push, so create a project access token with the `write_repository` scope and store it as the masked variable `CHANGELOG_PUSH_TOKEN`. `-o ci.skip` keeps the push from starting a new pipeline.

## Good to know

- **Protected branches**: when the branch only accepts pull requests, give the workflow a way past it, e.g. a ruleset bypass for GitHub Actions or a GitHub App token. On GitLab, allow the token's role to push.
- **develop and main**: when the release commit lands on `main`, merge `main` back into `develop`. Otherwise the test server keeps showing those entries as **Not live yet**.
- **Timezone**: dates use `app.timezone`. When that comes from the `.env`, set `APP_TIMEZONE` in the CI job too, since CI has no `.env`.
- **Not on the server only**: don't run the command in a server-side deploy script without committing the result. The next deploy brings the unreleased files back and dates them again.
