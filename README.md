# blockstudio-theme

A file-first [Blockstudio](https://blockstudio.dev) 7 block theme, and the
starting point for new WordPress projects. It is what five production themes
taught us, in one place, with checks that catch the mistakes that used to
reach production. [docs/lessons.md](docs/lessons.md) has every lesson.

- **One token source.** `theme.json` holds every colour, font, size, space,
  radius, shadow and breakpoint. Tailwind's theme is generated from it
  (`composer tokens`, and the check fails on drift), so the Site Editor,
  core blocks and utilities never drift.
  Colours changed in Site Editor > Styles restyle core blocks only, not
  utilities or the dark scheme: change `theme.json` and run `composer tokens`.
- **No build step.** Blockstudio compiles Tailwind v4 on the server from the
  classes in each page, and loads each block's CSS and JS only where the
  block renders.
- **Files, not database.** Templates, parts, blocks and pages live in git.
  Pages sync on deploy; the Site Editor still works.
- **Dark mode from a second palette.** No `dark:` variants anywhere.
- **Checks that bite.** Blockstudio PHPStan (extreme-theme), WordPress VIP
  PHPCS, the theme's own rules, and a browser job that installs WordPress
  from scratch, deploys the theme and checks every template with axe.

## Requirements

- WordPress 6.7 or later (tested on 7.1), PHP 8.2 or later, pretty permalinks.
- Blockstudio 7.7.15 or later: `composer install --no-dev` bundles it in
  `vendor/` (the release zip already has it), or install the Blockstudio
  plugin. When both are present the plugin wins and the bundled copy steps
  aside. Without either, wp-admin says so and the site falls back to plain
  core templates.
- An SEO plugin (The SEO Framework or similar) for meta tags. The theme
  prints none.

## Start a new project

1. Create the new repository from this one (GitHub: Use this template, or
   copy the files).
2. Rename everything in one go:

   ```bash
   php scripts/new-project.php --name="Acme" --slug=acme-theme --ns=acme
   ```

   Blocks become `acme/*`, tags `<bs:acme-section>`, PHP namespace `Acme\`,
   constants `ACME_*`. `--dry-run` lists the files first.
3. Set the brand in `theme.json`: palette, `custom.dark` (or delete it for a
   light-only site), `custom.contrast` pairs, fonts (put the woff2 files in
   `assets/fonts/`), sizes, spacing. Then `composer tokens` rewrites
   `tailwind.css` from it.
4. Decide on a Tailwind prefix now, if the site has content or plugins you do
   not control (`PREFIX` in `inc/tailwind.php`).
5. Replace the pages in `pages/`, the links in `inc/nav.php`, and
   `screenshot.png`.
6. `composer install && composer check`, then `composer agents` to regenerate
   `docs/blockstudio-contract.md`.

## Local development

The quickest is the bundled wp-env setup: `composer install && npm ci && npm
run env:start` gives http://localhost:8888 (admin / password) with CI's
WordPress and PHP, `WP_DEVELOPMENT_MODE` `theme`, pages synced and test
content added. Docker by default; `npm run env:start -- --runtime=php` needs
only PHP and WP-CLI.

Any other local WordPress works too (Cove, LocalWP). Link or copy the theme
into `wp-content/themes/`, then:

```bash
composer install                       # Blockstudio + the analysis tools
wp theme activate blockstudio-theme
wp rewrite structure '/%postname%/'
bash scripts/post-deploy.sh            # syncs pages/, sets the front and posts pages
```

Run `bash scripts/post-deploy.sh` (or `wp bs pages sync`) again after editing
anything in `pages/`. Template, part and block changes show on the next
request.

`/stylebook` (a private page, so log in) reads the design system back from
theme.json: swatches in both schemes, measured contrast, type scale, spacing,
radii, shadows and buttons, then the core blocks editors use (headings,
lists, quotes, table, code, buttons, details, columns, a coloured group,
search). Check it after changing a token or a block style.

## Deploy

Merging to `main` deploys (InstaWP or any host that pulls the repository).
After the files land, run the post-deploy script from the WordPress root; on
InstaWP, make it the post-deploy command:

```bash
bash wp-content/themes/blockstudio-theme/scripts/post-deploy.sh
```

It runs `wp bs pages sync` and fails the deploy if any page fails (live pages
stay as they were), then purges and re-warms prerendered HTML when static
prerendering is on. Purge the host or CDN cache after it. To make staging
match `main` again, run it with `--reset` (refuses on production); renamed
fields, removed pages and drift are in [docs/runbook.md](docs/runbook.md).
If the host does not
run `composer install`, either activate the Blockstudio plugin there or deploy
the release zip.

Each new version on `main` becomes a GitHub release
(`.github/workflows/release.yml`) with `blockstudio-theme.zip`, its SHA-256
and the version's changelog entry. The zip carries its own Blockstudio and
uploads in Appearance > Themes > Add New. Versions with a suffix
(`0.2.0-beta.1`) are pre-releases.

## Where things live

| Path | Holds |
| --- | --- |
| `style.css` | The theme header and version. No styles. |
| `functions.php` | Constants, includes and the `bootstrap()` of each `inc/` file that hooks: the whole map of what the theme hooks into. |
| `theme.json` | Every token, element default and core block style. `custom.dark` is the dark palette, `custom.contrast` the pairs CI measures, `custom.breakpoint` Tailwind's breakpoints. |
| `tailwind.css` | Generated from theme.json by `composer tokens`: the `@theme` block Blockstudio compiles and PHPStan validates utilities against. Never edited by hand. |
| `blockstudio.json` | Blockstudio settings: Tailwind, block tags (`starter/*`, `core/*`), assets compiled into the cache directory, editor policy, the PHPStan preset. |
| `inc/tokens.php` | `Starter\Tokens`: typed reads of theme.json (palette, sizes, spacing, radii, shadows, breakpoints, dark palette, fonts), the Tailwind `@theme` block and WCAG contrast maths. No WordPress calls, so the scripts share it. |
| `inc/blockstudio.php` | The wp-admin notice when Blockstudio is missing or too old; moves Blockstudio's cache to the temp directory on read-only hosts (WordPress VIP). |
| `inc/blocks.php` | Helpers block templates read their fields through (text, repeater rows, links, files, band values, fragment ids): values, never classes. |
| `inc/setup.php` | Theme supports, translations (`languages/`, pattern titles), the block and pattern categories, font preloading. |
| `inc/tailwind.php` | Feeds `tailwind.css` to Blockstudio without Preflight, utilities unlayered, optional prefix. |
| `inc/color-scheme.php` | Light, dark, system: the pre-paint script and the preset overrides (screens only; paper is light). |
| `inc/nav.php` | The site's links; a page link shows once the page is published. |
| `inc/pages.php` | Page sync hooks: description to excerpt, `pageTemplate` to the page template, front and posts pages, cache purge, stable lastmod. |
| `inc/archives.php` | Sends each term to `term-hierarchical` or `term-flat` by its taxonomy, and the cached lookups the archive introductions need (first post, related terms, neighbouring periods). |
| `blockstudio/<block>/` | The `starter/*` blocks: `block.json`, `index.php`, optional `style.css`, `script.js`. |
| `blockstudio/fields/<name>/` | Field groups more than one block uses (`band`: tone, width, space), placed with `{"type": "custom/<name>"}`. |
| `blockstudio/global/` | Site-wide CSS, print styles included (`init.php` must stay: it is what makes Blockstudio load the folder). |
| `languages/` | `blockstudio-theme.pot`, written by `composer pot` and checked by CI; a project's `.po`/`.mo` files go beside it. |
| `templates/` | `index.html` (native, the block-theme flag) and Blockstudio templates: front-page, page, single, home, search, 404, attachment, `full-width` (a page template editors can pick), and one per kind of archive: `author`, `date`, `term-hierarchical` and `term-flat` (chosen in `inc/archives.php`), with `archive` for post type archives and as the fallback. Each archive has its own introduction block; blog, search, post type archives and 404 share `starter/list-intro`. |
| `parts/` | Header and footer parts, each placing its block, and `post-list`: the one list of posts the blog, archives and search share. |
| `bs-patterns/` | Inserter patterns built from the theme's blocks: page opening, card grid, FAQ, call to action, text section. |
| `pages/` | File-backed pages: home, about (Markdown), blog (the posts page), stylebook (private). |
| `assets/fonts/` | Self-hosted Archivo variable (SIL OFL 1.1). |
| `scripts/post-deploy.sh` | Page sync and cache refresh after a deploy; `--reset` makes staging match the files. Ships with the theme. |
| `scripts/rename-field.php`, `scripts/reset-staging.php` | WP-CLI helpers for `docs/runbook.md`: move stored values when a block field is renamed; the staging reset. Ship with the theme. |
| `scripts/check.php` | The theme's own rules. |
| `scripts/tokens.php` | Writes `tailwind.css` from theme.json (`composer tokens`). Development only, like `check.php`, `pot.php` and `new-project.php`: none of them is in the release zip, and each runs only from the command line. |
| `scripts/pot.php` | Writes the translation template (`composer pot`, needs WP-CLI); `--check` is CI's drift check. |
| `scripts/new-project.php` | Renames the boilerplate for a new project. |
| `tests/theme.spec.js` | Browser checks of the theme that hold on any site (Playwright + axe, keyboard). Keep it in a new project. |
| `tests/demo.spec.js` | Browser checks of the sample pages. Replace it in a new project. |
| `tests/helpers.js` | `checkPage()`, axe and login, shared by both. |
| `tests/php/`, `phpunit.xml.dist` | Unit tests for pure PHP (`composer test`): `inc/tokens.php` and `inc/blocks.php`. Keep them in a new project. |
| `tests/lighthouse.mjs`, `tests/lighthouse-budget.json` | The Lighthouse budget CI holds the theme to: scores, Core Web Vitals, bytes per resource type. |
| `.wp-env.json`, `tests/wp-env-setup.sh` | The local site (`npm run env:start`): CI's WordPress and PHP, theme development mode, pages and test content set up on start. |
| `tests/global-setup.js` | Logs Playwright in once, for the checks that need an editor. |
| `tests/router.php` | Router for PHP's built-in server, so missing files reach WordPress as on a real server. |
| `tests/fixtures.sh` | Test content the theme checks need (posts with comments, closed comments and a password, sticky and dated posts, a category, tag, author, image, a plain page and a full-width page) and `tests/fixtures.json`, the URLs they cannot guess. Idempotent. |
| `docs/lessons.md` | What the five themes taught, and what this theme does about each. |
| `docs/playbook.md` | How an agent turns a site brief into a site: the rails, the order of work, the blocks and patterns to reach for. |
| `docs/runbook.md` | Field renames, page renames and removals, drift, the staging reset, rollback. |
| `docs/blockstudio-contract.md` | Generated by `composer agents`: what Blockstudio's analysis enforces here. |

## Building pages

A page in `pages/<name>/` is a `page.json` and an `index.php` of HTML-like
markup (or `index.md`). Sections are bands:

```html
<bs:starter-section tone="surface" width="wide" space="xl">
  <h2>Heading</h2>
  <p>Any blocks or HTML.</p>
</bs:starter-section>
```

`tone` is `base`, `surface`, `contrast` or `primary` (the last two invert
everything inside, in both schemes), `width` is `content` or `wide`, `space`
is `m` to `xxl`. Utilities read the tokens: `bg-surface`, `text-muted`,
`p-m`, `gap-s`, `text-x-large`, `rounded-md`, `shadow-md`, `max-w-content`,
`lg:grid-cols-3`. Tailwind's own palette and scales are switched off, so a
stray `bg-red-500` produces nothing.

Inside a band, compose the theme's blocks before writing markup:
`starter-hero` (page opening), `starter-features` (short facts),
`starter-cards` (a grid of linked cards, optional images),
`starter-faq` (questions that open without JavaScript) and `starter-cta`
(one ask, best in a `contrast` or `primary` band).

A pattern in `bs-patterns/<name>/` is a `pattern.json` (name `starter-<name>`,
category `starter`) and an `index.php` in the same markup. Patterns appear in
the editor's inserter under the theme's name; editors start a page from them
instead of from bare core blocks.

## Checks

```bash
composer check          # scripts/check.php, unit tests, PHPCS, PHPStan, contract
```

The browser checks need a running site. `npm run env:start` (wp-env, with
Docker) brings up the one CI tests: same WordPress and PHP, theme active,
pages synced, test content added. Add `-- --runtime=php` to run it without
Docker (PHP and WP-CLI on your PATH).

```bash
npm ci
npm run env:start                                       # http://localhost:8888, admin / password
SITE_URL=http://localhost:8888 WP_PASS=password npx playwright test
SITE_URL=http://localhost:8888 npm run lighthouse       # the performance budget
npm run env:stop                                        # env:reset starts over, env:destroy removes it
```

With PHP's built-in server, pass `tests/router.php` so missing files reach
WordPress: `php -S localhost:8080 -t /path/to/wordpress tests/router.php`.

CI runs all of it on every pull request; see
[AGENTS.md](AGENTS.md#checks) for what each check covers.

## License

GPL-2.0-or-later, see `LICENSE`. Archivo is under the SIL Open Font License
1.1.
