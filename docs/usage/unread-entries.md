# Unread entries

The topbar button and the user menu item show a dot when entries were added since the user last opened the page. On the page, those entries are marked too. Opening the page clears the dot.

The moment a user last opened the page is kept in the browser's localStorage, under `filament-changelog.last-opened.<hash of the user>`, so nothing is stored on the server. It's per browser: on another device, or after clearing browser data, the dot comes back. To see the dot again while testing, remove that key in the browser's dev tools.

Users who never opened the page see the entries of the last `initial_days` days as new. Change that, or turn the dots off, under [Unread](../configuration.md#unread) in the config, or per panel with `->unread()`.
