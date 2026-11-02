# JALT Accessibility

A WordPress plugin that adds a front-end accessibility toolbar: every visitor can adjust text size, fonts,
spacing, colours, motion and more, across the whole site. It recreates the Moodle plugin
[`local_accessibility`](https://github.com/adamjenkins/moodle-local_accessibility) 3.0.7 for WordPress. The
user-facing documentation is in [readme.txt](readme.txt) (WordPress.org format).

- WordPress 6.4 or later, PHP 8.1 or later; block and classic themes.
- Licence: GPL-3.0-or-later ([LICENSE](LICENSE)).

## Installation

There is no release zip yet, so build one from a checkout. The repository is private, so you need access to
`npojalt/wp-jalt-accessibility`. The plugin has no build step and no runtime dependencies: git, rsync and zip are
enough, with no Composer or npm.

1. Build the zip:

   ```bash
   git clone git@github.com:npojalt/wp-jalt-accessibility.git
   cd wp-jalt-accessibility
   mkdir -p ../build && rsync -a --exclude-from=.distignore ./ ../build/jalt-accessibility/
   (cd ../build && zip -qr ../jalt-accessibility.zip jalt-accessibility)
   ```

   This leaves `jalt-accessibility.zip` beside the checkout, holding only the files the plugin ships (`.distignore`
   lists everything left out).
2. In wp-admin, go to **Plugins → Add New Plugin → Upload Plugin**, choose the zip, then **Install Now** and
   **Activate**. The floating button appears on every front-end page straight away; nothing has to be set up.
3. If the site has a page cache (WP Super Cache, for example), clear it, so that pages cached before activation pick
   up the toolbar.
4. Optional: choose the features, their order, the button's position and the colour schemes under
   **Settings → JALT Accessibility**.

Without upload access, copy `build/jalt-accessibility/` into `wp-content/plugins/` (over SFTP, for example) and
activate it on the Plugins screen. Keep the folder name `jalt-accessibility`. A checkout's own folder name works too,
but a later zip upload would then install a second copy beside it instead of replacing it.

**Updating:** build the zip from the newer commit and upload it the same way. When WordPress asks, choose **Replace
current with uploaded**. The settings and every visitor's saved preferences are kept.

**Removing:** deactivating keeps everything. Deleting the plugin on the Plugins screen also deletes its settings,
every user's saved preferences and any fonts uploaded on its settings screen.

## How it works

| Part | Where |
|---|---|
| Feature registry, validators, labels | `src/Feature/` (one class per feature; `Registry::ORDER` is the default order) |
| Colour engine (WCAG contrast, OKLCH, surface ramp, 7:1 adjustment) | `src/Colour/`, mirrored in `assets/js/colour.js` |
| Settings (one option, `jalt_a11y_settings`) and the admin screen | `src/Settings.php`, `src/Admin.php` |
| User meta, the cookie mirror | `src/Preferences.php` |
| REST routes (`jalt-accessibility/v1`) | `src/Rest.php` |
| Head script, enqueueing, launcher, block, shortcode | `src/Front.php`, `assets/js/head.js` |
| Panel | `assets/js/toolbar.js` |
| Inline sizes, alt text, GIF freezing, guide, read aloud | `assets/js/effects.js` |
| Every visual rule | `assets/css/toolbar.css` (numbered by feature) |

Every active feature puts `data-a11y-<id>="<value>"` on `<html>`, and numeric and colour features set custom
properties (`--a11y-size`, `--a11y-lh`, `--a11y-ls`, `--a11y-ws`, `--a11y-measure`, `--a11y-font`, `--a11y-page`,
`--a11y-surface1`, `--a11y-surface2`, `--a11y-field`, `--a11y-hover`, `--a11y-text`, `--a11y-link`). A feature at
its default sets nothing, so no rule matches.

Page caches serve one copy of a page to everybody, so no visitor-specific setting is ever rendered into the HTML.
The inline head script (`wp_head` priority 0) reads the `jalt_a11y` cookie, validates every value exactly as the
server does (allowlists, ranges under the site's limits, locks, `#rrggbb` colours) and puts the attributes on
`<html>` before the first paint. For logged-in users the server's copy (user meta) is the source of truth: it is
written to the cookie on login, returned by every REST save, and re-synced by the panel if the cookie differs.

### Filters

| Filter | Default |
|---|---|
| `jalt_a11y_main_selectors` | `main, #main, .site-main, #primary, .wp-site-blocks main` (falls back to `body`) |
| `jalt_a11y_content_selectors` | `.entry-content, .wp-block-post-content, .comment-content, .widget, .wp-block-html` |
| `jalt_a11y_exclude_selectors` | `#wpadminbar` (the plugin's UI, `[contenteditable]` and iframes are always left alone) |
| `jalt_a11y_colour_tokens` | theme.json presets and common theme variables, mapped to the scheme's colours |
| `jalt_a11y_root_font_size` | `100` (percent; set it for a theme that sizes `<html>`, e.g. `62.5`) |
| `jalt_a11y_active` | `true` on front-end pages with at least one enabled feature |

## Development

```bash
composer install && npm ci
composer lint && composer phpcs && composer phpstan
WP_TESTS_DIR=/path/to/wordpress-tests-lib composer test     # PHPUnit (WordPress test suite)
npm run lint:js && npm run lint:css && npm run test:js
npx wp-env start && npx playwright test                    # browser tests (Docker), or set WP_BASE_URL
```

The browser tests create a fixture page through the REST API, logged in as `WP_USERNAME` / `WP_PASSWORD`
(wp-env's `admin` / `password` by default).

## Credits

- Adam Jenkins: author of this plugin, and maintainer and author of the 3.0 rebuild of the Moodle plugin.
- Ponlawat Weerapanpisit: original author of the Moodle plugin and its widget framework.
- Bartlomiej Jencz: the 2024 work on moving the Moodle plugin to Moodle's hooks API.

Fonts and images included, with their sources and licences, are listed in [readme.txt](readme.txt).

## Licence

2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
2024 Bartlomiej Jencz <bartlomiej.jencz@p.lodz.pl>
2026 Adam Jenkins <adam@wisecat.net>

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public
License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later
version. See [LICENSE](LICENSE).
