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

## Requirements

- WordPress 6.7 or later (tested on 7.1), PHP 8.2 or later, pretty permalinks.
- Blockstudio 7.7.15 or later: `composer install --no-dev` bundles it in
  `vendor/` (the release zip already has it), or install the plugin, which
  wins when both are present.
- An SEO plugin for meta tags. The theme prints none.

## Start a new project

1. Create the repository from this one (GitHub: Use this template).
2. `php scripts/new-project.php --name="Acme" --slug=acme-theme --ns=acme`
   renames blocks, tags, namespace and constants (`--dry-run` lists files).
3. Set the brand in `theme.json` (palette, `custom.dark` or delete it,
   `custom.contrast`, fonts in `assets/fonts/`, sizes, spacing), then
   `composer tokens`.
4. Decide on a Tailwind prefix now if the site has content you don't control
   (`PREFIX` in `inc/tailwind.php`).
5. Replace `pages/`, the links in `inc/nav.php`, `screenshot.png` and
   `tests/demo.spec.js`.
6. `composer install && composer check && composer agents`.

An agent building a site from a brief follows [docs/playbook.md](docs/playbook.md).

## Local development

Any local WordPress works. Link or copy the theme into `wp-content/themes/`:

```bash
composer install
wp theme activate blockstudio-theme
wp rewrite structure '/%postname%/'
bash scripts/post-deploy.sh            # syncs pages/, sets the front and posts pages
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

With PHP's built-in server, pass `tests/router.php`:
`php -S localhost:8080 -t /path/to/wordpress tests/router.php`. CI runs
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
| `scripts/` | `post-deploy.sh` and `reset-staging.php` ship; `check.php`, `tokens.php` and `new-project.php` are development tools. |
| `tests/` | Browser checks (`theme.spec.js` keep, `demo.spec.js` replace), fixtures, unit tests, the Lighthouse budget. |
| `docs/` | Lessons, playbook, runbook, and the generated Blockstudio contract. |

## License

GPL-2.0-or-later, see `LICENSE`. Archivo is under the SIL Open Font License
1.1.
