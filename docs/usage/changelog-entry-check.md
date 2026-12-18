# Changelog entry check

A GitHub Actions check on pull requests: when a pull request changes something users will notice, it needs a changelog entry. No entry → the check fails (or warns), so the entry is added before merging instead of forgotten.

Whether a change is noticeable is decided by file path: by default changes in Filament, Livewire, mail, notifications, views, front-end assets and language files. Tests, refactors elsewhere, CI and dependency updates pass without an entry.

With the package's Boost skill installed, `/changelog setup entry-check` in Claude Code adds this workflow with your project's paths.

## Workflow

Save as `.github/workflows/changelog-entry-check.yml`:

```yaml
name: Changelog entry check

on:
  pull_request:
    types: [opened, synchronize, reopened, labeled, unlabeled]

env:
  # Changes in these paths are noticed by users and need a changelog entry.
  USER_FACING: '^(app/Filament|app/Livewire|app/Mail|app/Notifications|resources/(views|js|css)|lang)/'

  # The changelog folder (config `filament-changelog.path`).
  CHANGELOG: resources/changelog

  # true: fail the check. false: only show a warning.
  BLOCK: true

jobs:
  check:
    name: Changelog entry
    # Skipped for the no-changelog label, Dependabot and release pull requests.
    if: >-
      !contains(github.event.pull_request.labels.*.name, 'no-changelog')
      && github.actor != 'dependabot[bot]'
      && github.head_ref != 'develop'
      && !startsWith(github.head_ref, 'release/')
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v7
        with:
          fetch-depth: 0

      - name: Check for a changelog entry
        run: |
          changed=$(git diff --name-only "${{ github.event.pull_request.base.sha }}"...HEAD)
          user_facing=$(echo "$changed" | grep -E "$USER_FACING" || true)
          entries=$(echo "$changed" | grep -E "^$CHANGELOG/[^/]+\.md$" || true)

          if [ -z "$user_facing" ] || [ -n "$entries" ]; then
            echo "Changelog entry check passed."
            exit 0
          fi

          message="This pull request changes files users will notice, but has no changelog entry. Add one in $CHANGELOG/, or add the no-changelog label when users won't notice the change."

          if [ "$BLOCK" = true ]; then
            echo "::error::$message"
            exit 1
          fi

          echo "::warning::$message"
```

Then:

1. Create the label: `gh label create no-changelog --description "No changelog entry needed"`.
2. To block merging, make **Changelog entry** a required status check in the branch protection or ruleset of your main branch. A check skipped by the label counts as passed.
3. Change `USER_FACING` to the paths your users notice, e.g. add `|routes` or remove `app/Mail`.

## Extras

### Entries dated on release

In projects that date entries on release (see [Releasing](releasing.md)), make sure new entries are written as unreleased. Add this to the `run` script, right after the `entries=` line:

```bash
dated=$(git diff --name-only --diff-filter=A "${{ github.event.pull_request.base.sha }}"...HEAD -- "$CHANGELOG" | grep -E '/[0-9]{4}-[0-9]{2}-[0-9]{2}-[^/]+\.md$' || true)

if [ -n "$dated" ]; then
  echo "::error::New entries are dated on release: name them <slug>.md with date: unreleased. Dated: $dated"
  exit 1
fi
```

### Validate entries

To also check the entries themselves, add these steps after the check. They need PHP and the Composer dependencies:

```yaml
      - uses: shivammathur/setup-php@v2
        with:
          php-version: "8.4"

      # Only needed for private packages:
      # - run: composer config github-oauth.github.com ${{ secrets.COMPOSER_TOKEN }}

      - run: composer install --no-interaction --no-progress --prefer-dist

      - name: Validate changelog entries
        run: php artisan changelog:validate
```
