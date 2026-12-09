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
- **A look of each site's own.** The blocks here are worked examples of
  the methods, not parts to assemble a site from: a new project keeps them
  in `reference/` and designs its own header, opening and sections from a
  concept. Nothing about the look comes with the theme: no directions,
  palettes or fonts to pick from. The colours, type and sections are
  decided for each site (`docs/playbook.md`), `composer design` applies
  them, and the check fails a site that is still the boilerplate in new
  colours.

## Requirements

- WordPress 6.7 or later (tested on 7.1), PHP 8.2 or later, pretty permalinks.
- Blockstudio 7.7.15 or later: `composer install --no-dev` bundles it in
  `vendor/` (the release zip already has it), or install the plugin, which
  wins when both are present.
- An SEO plugin for meta tags. The theme prints none.

## Start a new project

1. Create the repository from this one (GitHub: Use this template). From a
   plain `git clone`, drop the boilerplate's history first:
   `rm -rf .git && git init`.
2. `php scripts/new-project.php --name="Acme" --slug=acme-theme --ns=acme
   --author="Acme Co." --author-uri=https://acme.test --repo=owner/acme-theme`
   renames blocks, tags, namespace and constants, and prints the theme
   header it wrote (`--dry-run` lists files). Write the Description in
   `style.css` yourself.
3. Draw first screens and let the owner pick, in
   [Blockstudio Bench](https://github.com/webmultipliers/blockstudio-bench),
   which makes the site's folder with this theme in it. Then land the
   design: write the proposal the owner picked as an answers
   file (the playbook says how each value is decided), then
   `composer design -- --answers=FILE --apply`. It writes `design.json`,
   the proposal's tokens to `theme.json`, a stub for each block the site
   will design, and scaffolds the home page. An existing site gets a seed with `composer design -- --adopt`.
4. Decide on a Tailwind prefix now if the site has content you don't control
   (`PREFIX` in `inc/tailwind.php`).
5. Replace `pages/`, the links in `inc/nav.php`, `screenshot.png` and
   `tests/demo.spec.js`.
6. `composer install && composer check && composer agents`.

An agent building a site from a brief follows [docs/playbook.md](docs/playbook.md).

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
| `site.json` | How people get in touch, written by `composer design -- --apply` from `design.json` and read by blocks through `Starter\Site\contact()`. A designed site only. |
| `docs/design/studio.json`, `docs/design/lineage.json` | What the design studio hands over when the owner picks: the run, and every input the designers were shown with its rights. The studio itself is [Blockstudio Bench](https://github.com/webmultipliers/blockstudio-bench)'s since 0.13.0; `docs/design/brief.md`, `scripts/design/studio.mjs` and the `--roll`, `--refs`, `--more` and `--pick` commands stay through 0.13.x for runs already started, and go in 0.14.0. |
| `design.json` | What the site is about and how it is put together: concept, header and footer blocks, home story (`composer design`). Colours, fonts and sizes are in `theme.json`. |
| `reference/` | In a new project only: the boilerplate's blocks and patterns, kept to read, not loaded. |
| `scripts/` | `post-deploy.sh` and `reset-staging.php` ship; `check.php`, `tokens.php`, `new-project.php` and `design.php` (with `design/`: the rules it checks) are development tools. |
| `tests/` | Browser checks (`theme.spec.js` keep, `demo.spec.js` replace), fixtures, unit tests, the Lighthouse budget. |
| `docs/` | Lessons, playbook, methods (how a block is made, with screenshots), runbook, the boilerplate's frozen design fingerprint (`baseline/`), and the generated Blockstudio contract. |

## License

GPL-2.0-or-later, see `LICENSE`. The font in `assets/fonts/` is under the SIL Open Font License 1.1 and
carries its licence file; a font a site adds needs an open licence and
its licence file beside it.
