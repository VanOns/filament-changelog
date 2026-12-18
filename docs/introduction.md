# Introduction

Show a client-facing changelog on its own page in your Filament admin panel, so the people using the panel can see
what's new and what has changed.

## Features

- **What's new page** — entries listed newest first, grouped by release or day, with search and filters
- **Markdown entries** — one file per entry in your app, written for the panel's users rather than for developers
- **Unread dot** — a button left of the user menu shows a dot when there's something new
- **Sidebar and user menu** — optional navigation and user menu items
- **Dashboard widget** — the latest changes on the dashboard
- **Types, categories and scopes** — kinds of change, where it happened and who it is for, all configurable
- **Releasing** — write entries as unreleased and date them when they go live
- **Validation** — `changelog:validate` checks entries locally and in CI
- **Laravel Boost** — a guideline and a `changelog` skill, so AI agents offer a changelog entry after every
  user-visible change and can build the first changelog from your git history
