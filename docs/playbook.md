# Playbook: from a prompt to a site

For an agent (or a person) handed a short brief, such as "a farm-to-table
restaurant in Portland called Hearth & Vine", who has to turn this
boilerplate into that site. Read `AGENTS.md` first and `docs/lessons.md`
when a rule surprises you. When this file and the code disagree, the code
and `scripts/check.php` win: fix this file in the same pull request.

Stay inside the rails, prefer boring, correct and checked over clever, and
ship the smallest site that fully answers the prompt and passes every check.
Then stop.

## The rails

Never break these. Each is enforced or explained elsewhere; they are
repeated here because a site built without them fails late and expensively.

1. **`theme.json` is the only place a value lives.** Colours, fonts, sizes,
   spacing, radii, shadows. No colour literal anywhere else (the check
   fails); no new CSS file for something a token or a block already does.
2. **Everything is a file.** Pages in `pages/`, templates in `templates/`,
   parts in `parts/`, patterns in `bs-patterns/`, blocks in `blockstudio/`,
   links in `inc/nav.php`. Nothing is built by clicking in wp-admin.
3. **Pages reach WordPress only through the deploy's sync**
   (`scripts/post-deploy.sh`). Never write page content into the database.
4. **No build step.** No Node, no bundler, no CSS compile. Tailwind classes
   go literally in markup and Blockstudio compiles them on the server.
5. **Dark mode is a second palette** (`settings.custom.dark`), never
   `dark:` variants. Either complete it or delete it for a light-only site.
6. **JavaScript only enhances.** Every page works without it.
7. **Copy states facts.** No invented testimonials, client logos, awards,
   counts, prices, opening hours, addresses or quotes. An empty-looking
   section is not a reason to make one up: leave the section out, or write
   copy that is true without a source and mark the gap for the owner.
8. **Done means green**: `composer check` and the browser tests pass. A
   site that looks right and has not been checked is not done.

## The workflow

Work through it in order, once. Each step ends in files.

### 1. Read the prompt

Write down, in one place you will put in the pull request:

- the business, its name exactly as given, and what a visitor should do
  (book, call, enquire, read, buy elsewhere);
- the pages the site needs (usually 3 to 6);
- what the prompt says about look and voice;
- every assumption you made, so the owner can correct it.

If a vertical below fits, start from its shape.

### 2. Start the project (fresh copy only)

```sh
php scripts/new-project.php --name="Hearth & Vine" --slug=hearth-vine-theme --ns=hearthvine \
  --author="Hearth & Vine" --author-uri=https://hearthvine.example --repo=owner/hearth-vine-theme
```

It renames the namespace everywhere, prints the theme header it wrote and
what is left by hand (the Description in `style.css` among it). Leave out
`--author` or `--repo` and the starter's values stay; the summary says so.
If the copy came from `git clone` rather than a template, it still carries
the starter's history: `rm -rf .git && git init` before the first commit. The
block names in this file (`hero`, `cards`, ...) stay the same; only their
prefix changes.

### 3. Set the design system in `theme.json`

Change values, not structure, and change them in place: edit the lines
that hold the values. Loading theme.json in a script and writing it back
reformats the whole file and buries a 15-line change in a 350-line diff.

- **Palette**: keep the eight names (`base`, `surface`, `contrast`,
  `muted`, `line`, `primary`, `on-primary`, `accent`) and their roles:
  `base` the page, `surface` a quiet band, `contrast` text, `muted`
  secondary text, `line` rules, `primary` links and buttons with
  `on-primary` on top, `accent` a highlight. Derive a brand from one or two
  colours; don't add names. Set the same eight in `custom.dark`, or delete
  `custom.dark` and say the site is light only.
- **Contrast**: `custom.contrast` lists the pairs that must pass (4.5:1 for
  text). `php scripts/check.php` measures every pair in both schemes; fix
  a failing pair by moving the colour, never by deleting the pair.
- **Fonts**: one family is self-hosted (Archivo, in `assets/fonts/`, with
  `fontFace` entries); monospace is the system stack. A new family means
  its woff2 files in `assets/fonts/` (latin subset, variable if there is
  one) and new `fontFace` entries; preloading follows from theme.json. No
  Google Fonts, no CDN. Keep the slugs `sans` and `mono`.
- **Sizes, spacing, radii, shadows**: adjust values if the brand needs it,
  keep the slugs. A new slug must not collide with another kind's (the
  check fails on `text-large` meaning two things).
- Then `composer tokens` to regenerate `tailwind.css`, and commit both.

### 4. Decide the pages and the navigation

- `pages/home` is the front page and `pages/blog` the posts page; keep
  those names (`inc/pages.php` points Reading settings at them). Delete
  `blog` only if the site has no posts, and say so.
- Keep `pages/stylebook` (private; it is how the owner checks the tokens).
- One folder per other page: `page.json` (`name`, `title`, `slug`,
  `description`, `templateLock: "all"`, or `false` if editors will rewrite
  it) and `index.php`, or `index.md` for a page that is mostly prose.
  `"pageTemplate": "full-width"` for a page made only of sections.
- Links go in `inc/nav.php` (`primary` for the header, `footer`).
- Adding or removing a page changes the contract: run `composer agents`
  and commit `docs/blockstudio-contract.md`.

### 5. Compose each page

Reach for things in this order, and stop at the first that fits:

1. **A pattern** in `bs-patterns/`, copied into the page and rewritten:
   `hero` (page opening), `cards` (card grid), `faq`, `cta`, `text`
   (heading and prose).
2. **The theme's blocks**, inside `<bs:starter-section>` bands:

   | Block | For | Fields |
   | --- | --- | --- |
   | `section` | a full-width band around other blocks | `tone` (base, surface, contrast, primary), `width` (content, wide), `space` (m to xxl) |
   | `hero` | the page's opening, once, first | `heading`, `text`, `level`, `primary`, `secondary` links |
   | `features` | up to six short facts in a grid | `heading`, `items` (title, text) |
   | `cards` | linked teasers, optional images | `heading`, `items` (image, title, text, link), `columns` |
   | `faq` | questions that open, no JavaScript | `heading`, `items` (question, answer) |
   | `cta` | one ask, centred | `heading`, `text`, `primary`, `secondary` |

3. **Core blocks** as plain HTML (`<h2>`, `<p>`, `<ul>`, `<blockquote>`,
   `<table>`, `<img>`) or `<block name="core/columns">` etc.; they are
   styled by theme.json and shown on `/stylebook`.
4. **A light change to a pattern or a block's options.**
5. **A new block**, only when none of the above can say it. One job; every
   field declared with a `default`; shared options in a field group; classes
   written literally in `class` attributes; copy the structure of the
   nearest existing block. Then `composer agents`.

Blocks the templates already use, so a page never needs them: `site-header`,
`site-footer`, `brand`, `theme-toggle`, `list-intro`, `author-intro`,
`category-intro`, `tag-intro`, `date-intro`, `post-meta`, `post-nav`,
`empty-state`, `search-form`, `attachment`, `stylebook`.

Fewer, stronger sections beat many thin ones. A home page is usually a
`hero`, two or three sections, and a `cta`.

### 6. Write the copy

Short paragraphs, concrete words, the business name spelled the same way
everywhere, one voice across the site. Images: real ones come from the
owner; until then use none, or a placeholder whose alt text says what the
real image should show. Links point at pages that exist.

### 7. Check, fix, repeat, stop

```sh
composer check                     # theme rules, unit tests, PHPCS, PHPStan
bash scripts/post-deploy.sh --path=/path/to/wordpress   # pages synced
SITE_URL=http://localhost:8080 WP_PASS=... npx playwright test tests/demo.spec.js
SITE_URL=http://localhost:8080 npm run lighthouse       # performance budget, before launch
```

`tests/theme.spec.js` needs the test content from `tests/fixtures.sh`
(posts, comments, an author biography, a sticky post), which you don't want
on a site you will show anyone, and there is no undo for it. So a demo site
runs `demo.spec.js` only, as above; the full suite runs in CI on every pull
request, or locally on a throwaway install:

```sh
bash tests/fixtures.sh --path=/path/to/throwaway/wordpress
SITE_URL=http://localhost:8081 WP_PASS=... npx playwright test
```

Replace `tests/demo.spec.js` with one `checkPage()` per page the site
ships; keep `tests/theme.spec.js` as it is (a template you add gets one
line in its list). A page over the Lighthouse
budget is usually an image: export it at the size it is shown and let
WordPress make the smaller ones. Don't raise a limit in
`tests/lighthouse-budget.json`. Fix what fails, run again,
and when everything is green and every page in step 4 exists, stop. Bump
the version and write the changelog entry if this is a release.

## Two common shapes

**Restaurant, café, hospitality.** Pages: Home, Menu, About (story,
sourcing, people), Visit (address, hours, booking). Home: `hero` with the
booking link as the primary action, `features` for what makes the place
itself, `cards` to Menu and Visit, `cta` to book. Menu as `index.md` or
headings and lists. Voice: warm and specific, about food and place, not
adjectives. Hours, prices and the address come from the owner: leave them
marked if the prompt doesn't give them.

**Professional services (law, accounting, consulting).** Pages: Home,
Services (or one page per service when there are few), About (people,
approach), Contact. Home: `hero` that says who they help with what, `cards`
for services, `faq` for the questions clients ask first, `cta` to get in
touch. Voice: clear and calm, plain words, no promises of outcomes. Contact
forms belong to a forms plugin: link to the contact page and say so.

Anything else: map it onto the closest shape and the existing patterns.

## When to ask

Ask the owner only where a wrong guess is expensive to undo:

- the kind of business or the site's main goal is unclear;
- brand colours or light-only versus dark matter to them and aren't given;
- a page they clearly need can't be inferred;
- the prompt asks for something the theme leaves to plugins (forms, shop,
  booking engine, SEO, analytics, consent).

Otherwise choose the smallest reasonable option, name it in your list of
assumptions, and carry on.

## Done

- `composer check` passes with no findings (no errors and no warnings).
- The browser tests pass at desktop and phone width (`theme.spec.js`
  unchanged but for a line per added template, and green in CI;
  `demo.spec.js` rewritten for the site's pages).
- Every page from step 4 exists in `pages/` and, where it should, in
  `inc/nav.php`.
- `theme.json` and `tailwind.css` are committed together; `/stylebook`
  reads well in light and dark.
- No colour or spacing outside tokens; no new block that an existing one
  could have done.
- The pull request lists the assumptions and the gaps left for the owner
  (real images, hours, prices, contact details).
