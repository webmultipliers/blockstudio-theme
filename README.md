# blockstudio-theme

A file-first [Blockstudio](https://blockstudio.dev) 7 block theme, and the
starting point for new WordPress projects. It is what five production themes
taught us, in one place. [docs/lessons.md](docs/lessons.md) has every lesson;
[AGENTS.md](AGENTS.md) is the operating guide for changing the theme.

- **One token source.** `theme.json` holds every value. Tailwind's theme is
  generated from it (`composer tokens`). Colours changed in Site Editor >
  Styles restyle core blocks only: change `theme.json` instead.
- **No build step.** Blockstudio compiles Tailwind v4 on the server and loads
  each block's CSS and JS only where the block renders.
- **Files, not database.** Templates, parts, blocks and pages live in git.
  Pages sync on deploy.
- **Dark mode from a second palette.** No `dark:` variants.
- **No look to pick from.** The blocks here are worked examples of the
  methods ([docs/methods.md](docs/methods.md)) and make the demo site.
  Nothing about a site's look comes with the theme: no directions,
  palettes or fonts to pick from.

## Requirements

- WordPress 6.7 or later (tested on 7.1), PHP 8.2 or later, pretty permalinks.
- Blockstudio 7.7.15 or later: `composer install --no-dev` bundles it in
  `vendor/` (the release zip already has it), or install the plugin, which
  wins when both are present.
- An SEO plugin for meta tags. The theme prints none.

## Start a new project

New sites are made with
[Blockstudio Bench](https://github.com/webmultipliers/blockstudio-bench),
which copies this theme into a folder of the site's own, renames its
placeholders (the `starter` block and PHP namespace, the theme's name and
slug) and takes the site from a brief to a design. The theme itself holds
no design or project-making tools.

## Local development

Any local WordPress works. Symlink or copy the theme into
`wp-content/themes/`; a symlink to your working copy is fine (the full
browser suite passes with the theme linked in from outside WordPress):

```bash
composer install
wp theme activate blockstudio-theme
wp rewrite structure '/%postname%/'
bash scripts/post-deploy.sh            # syncs pages/, sets the front and posts pages
```

The scripts call `wp`. Set `WP_CLI` when WP-CLI goes by another name, and
pass `--path` to the WordPress root. It must be WP-CLI itself: a `wp` that
wraps a local tool's own `wp` command can end up calling itself forever.
With Cove, for example, use the `wp` it installs:

```bash
bash scripts/post-deploy.sh --path="$(cove path acme)"
SITE_URL=https://acme.test IGNORE_HTTPS_ERRORS=1 WP_PASS=... npx playwright test tests/demo.spec.js
```

Run the post-deploy script again after editing `pages/`; template, part and
block changes show on the next request. `/stylebook` (private, log in) shows
the design system and the core blocks; check it after changing a token.

## Checks

```bash
composer check                                   # theme rules, unit tests, PHPCS, PHPStan
bash tests/fixtures.sh --path=/path/to/wordpress # test content, once
npm ci && SITE_URL=http://localhost:8080 WP_PASS=... npx playwright test
SITE_URL=http://localhost:8080 npm run lighthouse   # by hand, before a launch
```

- `tests/theme.spec.js` needs the fixtures (posts, comments, an author
  biography), which stay on the site. Run it on a throwaway install, or let
  CI run it; on a site you will show someone, run `tests/demo.spec.js` only.
- `WP_PASS` is the admin password. It defaults to `admin`, which local
  tools that generate a password won't match; `WP_USER` sets the login.
- `IGNORE_HTTPS_ERRORS=1` accepts a local site's untrusted certificate,
  for the login, the tests and `npm run lighthouse`.
- If `npm ci` fails because node can't load a library after a Homebrew
  install upgraded one, `brew upgrade node`.

With PHP's built-in server, pass `tests/router.php`:
`php -S localhost:8080 -t /path/to/wordpress tests/router.php`.
`npm run lighthouse` takes `CHROME_PATH=...` if Playwright's own Chromium
is not installed. CI runs
everything but Lighthouse on every pull request; [AGENTS.md](AGENTS.md#checks)
says what each check covers.

## Deploy

Merging to `main` deploys. After the files land, run
`bash wp-content/themes/blockstudio-theme/scripts/post-deploy.sh` from the
WordPress root (on InstaWP, the post-deploy command), then purge the host or
CDN cache. `--reset` makes staging match `main` (refuses on production);
[docs/runbook.md](docs/runbook.md) covers drift, renames and rollback.

Each new version on `main` becomes a GitHub release with an installable zip
that carries its own Blockstudio. Versions with a suffix are pre-releases.

## Where things live

| Path | Holds |
| --- | --- |
| `theme.json`, `tailwind.css` | Every token; the Tailwind theme generated from it. |
| `functions.php`, `inc/` | Constants and each `inc/` file's `bootstrap()`: the map of what the theme hooks. |
| `blockstudio/` | The `starter/*` blocks, shared field groups (`fields/`) and site-wide CSS (`global/`). |
| `templates/`, `parts/` | The native `index.html` and the Blockstudio templates and parts. |
| `bs-patterns/`, `pages/` | Inserter patterns; file-backed pages. |
| `site.json` | Optional. How people get in touch (`{"contact": {"method", "value"}}`), read by blocks through `Starter\Site\contact()`. The demo has none. |
| `scripts/` | `post-deploy.sh` and `reset-staging.php` ship (with `deploy.json`, the site's title, when a site has one); `check.php` and `tokens.php` are development tools. |
| `tests/` | Browser checks (`theme.spec.js` keep, `demo.spec.js` replace), fixtures, unit tests, the Lighthouse budget. |
| `docs/` | Lessons, methods (how a block is made, with screenshots), runbook, and the generated Blockstudio contract. |

## License

GPL-2.0-or-later, see `LICENSE`. The font in `assets/fonts/` is under the SIL Open Font License 1.1 and
carries its licence file; a font a site adds needs an open licence and
its licence file beside it.
