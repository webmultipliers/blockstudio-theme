# Changelog

Each version: what changed for the site and why, in plain words, and how it
was checked. Newest first. The top entry's version must match `style.css` and
`STARTER_VERSION` (scripts/check.php).

## 0.1.1

- The Light/Dark/System switch no longer shows to visitors without
  JavaScript, where it could do nothing. Its `inline-flex` utility beat the
  browser's `[hidden]` rule; `[hidden]` now always hides
  (`blockstudio/global/global-styles.css`).
- Checked with a new browser test that loads the front page with JavaScript
  off and expects the switch hidden; the existing tests still pass.

## 0.1.0

The first version of the boilerplate, built from what vinnysgreen-theme,
wordricochet-theme, bmorewatched-theme, redeemid-theme and otw-bs-theme
learned. `docs/lessons.md` maps each decision to the theme it came from.

- Block theme with one native `templates/index.html` and Blockstudio
  templates for the front page, pages, posts, the blog, archives, search and
  404, plus header and footer parts.
- `theme.json` is the only token source. `composer tokens` writes Tailwind
  v4's theme from it to `tailwind.css` (checked for drift), fed to
  Blockstudio without Preflight and with utilities unlayered, so utilities
  beat WordPress's own styles and post content keeps its defaults.
- PHP in `inc/` follows Human Made's pattern: one namespace per file under
  `Starter\`, hooks added only in its `bootstrap()`, called from
  `functions.php`. theme.json is read through typed helpers
  (`Starter\Tokens`), so the strictest PHPStan level passes with no baseline.
- WordPress VIP: VIP coding standards in CI, and Blockstudio's cache moves to
  the temp directory on read-only hosts.
- Shared field groups (`blockstudio/fields/band`, from Blockstudio Plus) and
  tabbed block settings.
- Dark scheme from a second palette in theme.json, applied before first
  paint, with a Light/Dark/System switch that stays hidden without JavaScript.
- Blocks: site header (phone menu as a `<details>` disclosure), site footer,
  brand, colour scheme switch, section (full-bleed band with inverted tones),
  hero, features, stylebook.
- File-backed pages: home, about (Markdown), blog (posts page), stylebook
  (private). The first sync sets the front and posts pages; every sync copies
  `description` into the excerpt, purges stale caches and keeps unchanged
  pages' modified dates.
- `scripts/post-deploy.sh` for InstaWP and other hosts; `scripts/check.php`
  for the theme's own rules; `scripts/new-project.php` to rename the
  boilerplate.
- CI: PHP syntax on 8.2 and 8.4, the theme rules, WordPress VIP PHPCS,
  Blockstudio PHPStan (extreme-theme), the generated contract, Composer
  advisories, and a fresh WordPress install with the bundled Blockstudio
  running every template through Playwright and axe at two widths.
- Release workflow: each new version on `development` becomes a GitHub release with
  an installable zip that bundles Blockstudio.

Checked locally on WordPress 7.1.5 and Blockstudio 7.7.15 (bundled through
Composer): pages sync, every template renders without PHP notices, and the
browser checks pass at desktop and phone width (17 of 17, axe clean in light
and dark). PHPCS (VIP) and Blockstudio PHPStan (extreme-theme) report no
errors, and the contract is current.
