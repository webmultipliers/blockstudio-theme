# AGENTS.md

How to change this theme, for agents and people. Read "Start here" and
"Rules that break things"; open the reference sections below them only
when your task needs them. When this file and the code disagree, the code
wins: fix this file in the same pull request.

## What this is

A file-first Blockstudio 7 block theme: a model of how a theme is built
and the starting point for new ones. Blocks, templates, parts and pages
are files; `theme.json` holds every design token; Blockstudio compiles
Tailwind v4 on the server from the classes in each page. No build step.

- Block namespace `starter`, PHP namespace `Starter\`: placeholders a new
  project renames.
- Designing a site (briefs, proposals, sketches, the design seed, a new
  project's setup) is
  [Blockstudio Bench](https://github.com/webmultipliers/blockstudio-bench)'s
  job. None of it lives here.
- Other docs: `docs/lessons.md` (why the rules exist), `docs/methods.md`
  (how a block is made, shown in the boilerplate's blocks),
  `docs/blockstudio-contract.md` (generated: what Blockstudio's analysis
  enforces), `docs/runbook.md` (changes that reach existing content),
  `README.md` (setup, local commands, file map).
- Blockstudio reference: https://blockstudio.dev/llms-full.txt (write to
  the current docs).

## Start here

| Task | Read first | Then |
| --- | --- | --- |
| Change a colour, font, size, spacing, radius or shadow | `theme.json` | [Tokens and CSS](#tokens-and-css); run `composer tokens` |
| Add or change a block | the block's folder and one similar block, `docs/methods.md` | [Blocks](#blocks); `composer agents` if you added one |
| Change a template or part | its `index.php` and the blocks it places | [Templates and parts](#templates-and-parts); a new template needs a line in `tests/theme.spec.js` |
| Add or change a pattern | `bs-patterns/` | [Patterns and pages](#patterns-and-pages) |
| Add or change a page | `pages/<name>/` | [Patterns and pages](#patterns-and-pages); `docs/runbook.md` if the page is already on a site |
| Change navigation | `inc/nav.php` | |
| Add PHP behaviour | `functions.php`, the `inc/` file for that area | [PHP](#php) |
| Rename a field, or change something stored content uses | `docs/runbook.md` | say it in the changelog with what to do about stored values |
| Finish any change | [Working rules](#working-rules) | [Checks](#checks) |

## Rules that break things

Each of these has broken a build or a site. `scripts/check.php` or
Blockstudio's PHPStan catches most of them.

1. `theme.json` is the only place a value lives. No colour literal
   anywhere else. After changing it, run `composer tokens` and commit
   `tailwind.css` (drift fails the check).
2. Every block's `block.json` has a `"blockstudio"` object, at least
   `{"attributes": []}`. Without it the block renders nothing.
3. Every field has a `default`; repeaters have `min` and `max`.
4. Read fields through the helpers in `inc/blocks.php`
   ([table](#reading-fields)), never `$a['id']` or `$row['id']`.
5. Tailwind classes go literally in a markup `class` attribute (a ternary
   of literals is fine), never in a PHP variable or helper.
6. Variables in block templates are prefixed with the block
   (`$starter_section_*`): templates share one scope.
7. Template, part, pattern and page sources are markup compiled once. No
   PHP in them, and words written in them (a core block's attribute such
   as `prefix="..."` included) are never translated: text a visitor reads
   comes from a block, through `__()`. That is why the 404 heading is
   `starter/list-intro` and the tags line `starter/post-meta`.
8. Components (`"component": true`) render only through
   `bs_render_block( [ 'name' => 'starter/x' ] )`, never placed in a
   template, part, pattern or page.
9. Escape at the `echo`. Never `wp_enqueue_*` from a block. Never write
   inside the theme at runtime.
10. Pages sync only in `scripts/post-deploy.sh`, never on a request, cron
    or activation.
11. Never loosen a check to get green. Don't delete something because it
    looks unused: check templates, parts, pages, `bs_render_block` calls,
    published content and plugin settings first.

## Settled decisions

Don't revisit these unless the owner asks. Where sources disagree, this
order wins: the owner's production themes (`docs/lessons.md`), then
WordPress VIP and Human Made/Altis practice, then Blockstudio's docs and
Blockstudio Plus. Blockstudio's docs say what Blockstudio does; its
opinions on theme structure are weighed like any other.

| Area | Decision |
| --- | --- |
| Blockstudio | 7.7.15 or later (`STARTER_BLOCKSTUDIO_MIN`). Composer bundles it in `vendor/` (release zip, CI); the plugin works too, and the bundled copy steps aside when it is active. |
| Theme mode | A real block theme: one native `templates/index.html` (core blocks only); every other template and part is a Blockstudio folder (`template.json`/`part.json` + `index.php`). |
| Design | Nothing about a site's look ships with the theme: no directions, palettes, fonts or page outlines to pick from, and no presets, defaults or option lists for the look. A site's look is its own `theme.json` values and its own blocks. |
| Boilerplate blocks | Worked examples of `docs/methods.md`, and this repository's demo site. Not parts to place. |
| Tokens | `theme.json` holds palette, dark palette (`custom.dark`), fonts, sizes, spacing, radii, shadows, breakpoints, contrast pairs. |
| Tailwind | `tailwind.css` is generated and fed to Blockstudio by `inc/tailwind.php`. No Preflight, utilities unlayered, Tailwind's default palette and scales cleared. Optional prefix, decided once per project. |
| CSS | Plain CSS beside the block (`style.css`) reading `var(--wp--preset--*)`. Site-wide CSS in `blockstudio/global/`. SCSS only with `@import`, never `@use`. |
| Dark mode | `custom.dark` repoints WordPress's preset variables; no `dark:` variants. The choice lives in localStorage only. `custom.scheme`: `light-dark` (a switch), `light` (no `custom.dark`), `dark` (always dark on screen and in the editor, no switch, prints light). |
| Pages | Files in `pages/` (rule 10). |
| Navigation | `inc/nav.php`. A page link shows once its page is published. |
| SEO | The SEO plugin's job. The theme prints no meta tags; `page.json` `description` becomes the excerpt. |
| JavaScript | Only enhances: every page works without it. Interactivity API for behaviour; a block's store is named after the block (`starter/site-header`). |
| PHP structure | Human Made's bootstrap pattern ([PHP](#php)). |
| Hosting | Runs on WordPress VIP: VIP coding standards, no writes outside the temp and uploads directories, no uncached queries on the front end. |

## How rendering works

1. WordPress resolves the template hierarchy against `templates/`. A Site
   Editor customization wins over the file until it is reset.
2. Blockstudio compiles the template's `index.php` once into block markup:
   plain elements become core blocks; `<block name="core/x" />` and
   `<bs:starter-x />` place blocks. Nothing in it runs per request.
3. Each block's `index.php` renders with its fields in `$a`. Anything that
   depends on the request (current post, user, query, settings) happens in
   a block.
4. Blockstudio buffers the page, adds each rendered block's assets,
   compiles Tailwind from the final HTML and inlines it as
   `#blockstudio-tailwind`.

## Blocks

Folder `blockstudio/<name>/`: `block.json` + `index.php`, optional
`style.css` and `script.js`. The name is `starter/<folder>`.

- No block name may be another's name plus a dash (`menu` and
  `menu-card` clash).
- A tag attribute must be a declared field: that is why blocks take a
  `classes` field rather than `class`.
- Containers render `<InnerBlocks class="..." />`; never inspect
  `$innerBlocks`.
- Assets are files beside the block.
- Switch styles on values with `data-*` attributes and `data-[...]:`
  variants, as `section` does.
- Core block styles come from `theme.json`; use `.wp-element-button` for
  a link that looks like a button.
- A field group several blocks need lives once in
  `blockstudio/fields/<name>/field.json`, placed with
  `{"type": "custom/<name>"}`; the function that checks its values is in
  `inc/blocks.php`. Example: `band`.
- Group a block's settings with `tabs` (Content, Links, Layout) once it
  has more than a handful.
- Call theme code from a template by its full name
  (`\Starter\Nav\menu( 'primary' )`), never through `use`.
- Contact details (address, number, the form's page) come from
  `Starter\Site\contact()`, never a block's own default.

### Reading fields

A repeater row written in a page or pattern can leave a field out, and
Blockstudio does not fill it from the default, so every read goes through
`inc/blocks.php`:

| Field | Read with |
| --- | --- |
| text, select | `Starter\Blocks\text( $a, 'id' )` |
| repeater | `Starter\Blocks\rows( $a, 'id', 'required-field' )` (drops rows without that field) |
| link | `Starter\Blocks\link_value( $a, 'id' )` |
| files | `Starter\Blocks\attachment_id( $a, 'id' )`, then `wp_get_attachment_image()` |
| id for an element a URL fragment opens | `Starter\Blocks\anchor()` |

### Existing blocks

In this repository they are the demo site; read them for the methods.

| Kind | Blocks |
| --- | --- |
| Site chrome (placed by the parts, a layout each) | `site-header` (bar, centred, minimal), `site-footer` (compact, columns, statement) |
| Components | `brand` (sets no type or colour), `theme-toggle` (corners from the radius tokens), `placeholder` (the designed empty image slot: palette and motif, never a stock photo), `demo-art` (the demo's drawn art; `media` renders it for a row that names a scene) |
| Sections | `section` (full-bleed band: `band` field group, `classes`, split layout with a rail, the motif), `hero` (stack, split, cover, statement), `features`, `cards` (linked, optional images), `media` (image and words, alternating), `steps`, `gallery`, `quote`, `faq` (`<details>`), `cta`, `stylebook` (every layout previewed on `/stylebook`) |
| Template blocks (read the request) | `list-intro` (blog, search, post type archives, 404), `author-intro`, `category-intro` (terms with parents), `tag-intro` (terms without), `date-intro`, `post-meta` (date, author, Pinned, categories; `context="tags"` for the tags under a post), `post-nav`, `empty-state` (no results, empty list, 404), `search-form`, `attachment` |

## Templates and parts

- Every template starts with the header part and ends with the footer
  part: `<block name="core/template-part" slug="header" tagName="header" />`.
- `core/post-content` is `align="full"` with a constrained layout, so
  sections inside it can bleed.
- Don't add a template that would equal its fallback.
- Every list of posts is one part, `parts/post-list`. What differs is the
  top of the page:

  | Template | Introduction |
  | --- | --- |
  | `home`, `search`, `archive` (post type archives, the fallback) | `list-intro` |
  | `author` | `author-intro` |
  | `date` | `date-intro` |
  | `term-hierarchical` (any taxonomy with parents) | `category-intro` |
  | `term-flat` (any taxonomy without) | `tag-intro` |

- `inc/archives.php` adds the two term slugs to the hierarchy, so a
  site's own `category-{slug}` or `taxonomy-{tax}` template still wins.
  Lookups an introduction needs go there, bounded and cached.
- Left out on purpose: per-type singles, embeds and post formats; they
  fall through to `single`.
- Page templates editors can pick: `"postTypes": ["page"]` in
  `template.json` and a slug that doesn't start with `page-` (that prefix
  is the hierarchy's `page-{slug}`). Today: `full-width`.
- Core blocks editors use are shown on `/stylebook` and styled from
  `theme.json` `styles.blocks`. CSS only for what `theme.json` can't
  reach (comment thread layout, form fields WordPress prints), in
  `blockstudio/global/`.

## Patterns and pages

- Patterns: `bs-patterns/<name>/pattern.json` + `index.php`, the same
  markup as pages. Name `starter-<name>`, category `["starter"]`
  (registered in `inc/setup.php`); the check enforces both.
- Core and remote patterns stay off, so a section editors should reach
  for gets a pattern.
- Content two pages share is a pattern placed in each with
  `<block name="core/pattern" slug="blockstudio/starter-<name>" />`
  (Blockstudio registers patterns under `blockstudio/`).
- Pages: `pages/<name>/page.json` + `index.php` (markup) or `index.md`.
  - `templateLock: "all"` for pages that live in files; `false` when
    editors may change them.
  - `description` becomes the excerpt.
  - `"pageTemplate": "full-width"` puts the page on the full-width,
    no-title template; leave the key out to keep what an editor picked.

## Tokens and CSS

- Read `theme.json` from PHP through `Starter\Tokens`, never by decoding
  it again.
- The check fails on token collisions, an incomplete dark palette, a
  contrast pair below WCAG, colour literals and `@use`.

## PHP

- Each `inc/` file is one namespace under `Starter\`. A file that hooks
  does it in its `bootstrap()`, and `functions.php` calls every
  `bootstrap()`. Helper files (`tokens`, `blocks`, `nav`, `site`) have no
  hooks and no `bootstrap()`. Loading a file never hooks anything.
- Callbacks are `__NAMESPACE__ . '\\fn'`, not closures, so a hook can be
  found and removed.
- Global constants `STARTER_`, hook names `starter_`. Files start with
  `defined( 'ABSPATH' ) || exit;`. Short arrays.
- Standards: PHPCS `WordPress-VIP-Go` (`phpcs.xml.dist`). A
  `phpcs:ignore` names the sniff and says why.
- Escape late with the function for the context (`esc_html`, `esc_attr`,
  `esc_url`, `wp_kses_post`). Sanitise input where it arrives; never
  trust `$_GET`/`$_POST` unsanitised.
- Generated files (`tailwind.css`, the contract) are built by scripts and
  committed. Blockstudio's cache goes to the temp directory on VIP
  (`inc/blockstudio.php`).
- Queries: no direct SQL. `WP_Query` with `no_found_rows` when there is
  no pagination, a bounded `posts_per_page` (never `-1`), and
  `update_post_meta_cache`/`update_post_term_cache` off when the loop
  doesn't read them. No `meta_query` on a value for a front-end list: use
  a taxonomy. Wrap repeated expensive work in `wp_cache_*` with a group.
- Remote requests: `wp_safe_remote_get()` with an explicit timeout (3 s
  or less on the front end), cached, never on every request.
- Page cache: the HTML is the same for every anonymous visitor. No
  cookies, sessions or per-user output in templates; per-user bits load
  from JavaScript or the REST API.
- Configuration in code: settings the site depends on (reading settings,
  pages, navigation) come from files and the deploy, not wp-admin clicks.
- Strings use the `blockstudio-theme` text domain; a string that means
  different things in different places gets `_x()`. No `.pot` ships: a
  project that needs one runs
  `wp i18n make-pot . languages/blockstudio-theme.pot` and adds pattern
  titles and descriptions by hand (`inc/setup.php`,
  `translate_patterns()`).

## Working rules

1. Branch from `main`, one concern per pull request, narrow diffs.
2. A change that ships code bumps the version in three places together:
   `Version:` in `style.css`, `STARTER_VERSION` in `functions.php`, and a
   new `## x.y.z` entry at the top of `CHANGELOG.md`. Docs-only changes
   need none.
3. A changelog entry says what changed for the site and why, in plain
   words, and how it was checked. File-level "why" goes in the file's
   docblock.
4. After adding a block, field group, page, template or
   `blockstudio.json` setting, run `composer agents` and commit
   `docs/blockstudio-contract.md`.
5. A pull request calls out any visual change with the pages it affects.

## Checks

`composer check` runs everything that needs no WordPress. Passing it says
nothing about the browser checks, which need a running site (CI runs
them). How to run each locally: `README.md`, Local development and Checks.

| Command | What it runs |
| --- | --- |
| `php scripts/check.php` | The rules in `docs/lessons.md` no other tool knows: most of "Rules that break things", block name prefixes, manifests and sources in template, part and pattern folders, pattern names and category, the native index template, versions, tokens and contrast, ABSPATH and command-line guards, slugs WordPress would rewrite, the bootstrap pattern (every `bootstrap()` called), and every template visited by `tests/theme.spec.js`. |
| `composer test` | PHPUnit on the pure PHP in `tests/php`: `inc/tokens.php`, `inc/blocks.php`, `inc/site.php`, and `scripts/post-deploy.sh` against a stand-in WP-CLI (`DeployTest`). No WordPress loaded; a test that needs WordPress functions adds Brain Monkey. |
| `composer lint` | PHPCS, WordPress VIP. Warnings fail too. |
| `composer analyse` | Blockstudio PHPStan, `extreme-theme` preset: fields, block tags, schemas, escaping, Tailwind, JavaScript, Interactivity API, store names. No baseline: fix findings. |

CI (`.github/workflows/ci.yml`) runs those, then a browser job: a fresh
WordPress with the bundled Blockstudio, `scripts/post-deploy.sh` as a
deploy runs it, `tests/fixtures.sh` for content, the browser checks at
desktop and phone width, and an empty PHP error log.

- `tests/theme.spec.js`: the theme on any site. Every template (no PHP
  errors, Tailwind compiled, landmarks, no sideways scroll, axe WCAG 2.2
  AA), comments, sticky, protected and comments-closed posts, the dark
  scheme, the header (named nav, folded menu that opens and closes on
  Escape, the action on screen on phones, links without JavaScript; it
  finds the header by the part and `data-header-action`, not class
  names), the stylebook, and the keyboard (skip link, visible uncovered
  focus ring). It uses only WordPress URLs and fixture content, so a new
  project keeps it. A new template needs a line in it.
- `tests/demo.spec.js`: the sample pages, their links and the stylebook's
  preview of every layout. A new project replaces it with one
  `checkPage()` per page it ships.
- Lighthouse (`npm run lighthouse`: `tests/lighthouse.mjs`, limits in
  `tests/lighthouse-budget.json`) runs by hand, not in CI: before a
  launch and after adding a font, a library or large images. Phone
  profile, median of three runs on the home page, the posts page and a
  post with comments. Scores: performance and SEO 90, accessibility and
  best practices 100; plus LCP, TBT, CLS, and bytes and requests per
  resource type. SEO stops at 90 because meta descriptions are the SEO
  plugin's job.

## Deploy

`main` deploys. After the files land, run `scripts/post-deploy.sh`
(InstaWP: the post-deploy command). It sets the site title from
`scripts/deploy.json` when there is one, syncs pages, then purges and
warms prerendered HTML when that is on. It stops naming the failed stage
and what was already written. Purge the host or CDN cache last. Each new
version on `main` also becomes a GitHub release with an installable zip
(`.github/workflows/release.yml`).

A change that reaches existing content (a renamed field, a renamed or
removed page, a page that drifted from its file, staging that should match
`main`) follows `docs/runbook.md`: `scripts/post-deploy.sh --reset` makes a
non-production site match the files. A pull request that renames a field
says so in the changelog, with what to do about stored values.
