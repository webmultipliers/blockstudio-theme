# Playbook: from a prompt to a site

For an agent (or a person) handed a short brief, such as "a farm-to-table
restaurant in Portland called Hearth & Vine", who has to turn this
boilerplate into that site. Read `AGENTS.md` first and `docs/lessons.md`
when a rule surprises you. When this file and the code disagree, the code
and `scripts/check.php` win: fix this file in the same pull request.

The boilerplate gives you rails: tokens, templates, checks, accessibility,
deploys. It does not give you a look. A site that comes out as the
boilerplate in new colours has failed, however green its checks are. The
design step below lands a look of the site's own before any page is
written, and the check measures how far the result moved.

## The rails

Never break these. Each is enforced or explained elsewhere; they are
repeated here because a site built without them fails late and expensively.

1. **`design.json` owns the look.** Palette, type, rhythm, shape, motif,
   header, footer and the home page's sections come from the seed.
   `composer design -- --apply` writes them; editing theme.json by hand on
   a path the seed owns fails the check. Change the seed and apply again.
2. **`theme.json` is the only place a value lives.** No colour literal
   anywhere else (the check fails); no new CSS file for something a token
   or a block already does.
3. **Everything is a file.** Pages in `pages/`, templates in `templates/`,
   parts in `parts/`, patterns in `bs-patterns/`, blocks in `blockstudio/`,
   links in `inc/nav.php`. Nothing is built by clicking in wp-admin.
4. **Pages reach WordPress only through the deploy's sync**
   (`scripts/post-deploy.sh`). Never write page content into the database.
5. **No build step.** No bundler, no CSS compile. Tailwind classes go
   literally in markup and Blockstudio compiles them on the server.
6. **Dark mode is a second palette**, derived by the seed (or none, for a
   light-only scheme), never `dark:` variants.
7. **JavaScript only enhances.** Every page works without it.
8. **Copy states facts.** No invented testimonials, client logos, awards,
   counts, prices, opening hours, addresses or quotes, and no stock photos.
   An empty-looking section is not a reason to make one up: leave it out,
   or write copy that is true without a source and mark the gap.
9. **Done means green**: `composer check` and the browser tests pass. A
   site that looks right and has not been checked is not done.

## The workflow

Work through it in order. Each step ends in files.

### 1. Read the brief

Write down, in one place you will put in the pull request:

- the business, its name exactly as given, and what a visitor should do
  (book, call, enquire, read, buy elsewhere);
- the pages the site needs (usually 3 to 6);
- what the brief says, or implies, about look and voice;
- every assumption you made, so the owner can correct it.

### 2. Start the project (fresh copy only)

```sh
php scripts/new-project.php --name="Hearth & Vine" --slug=hearth-vine-theme --ns=hearthvine \
  --author="Hearth & Vine" --author-uri=https://hearthvine.example --repo=owner/hearth-vine-theme
```

It renames the namespace everywhere, resets `design.json` (the check fails
until step 4), prints the theme header it wrote and what is left by hand.
Leave out `--author` or `--repo` and the boilerplate's values stay; the
summary says so. If the copy came from `git clone` rather than a template,
it still carries the boilerplate's history: `rm -rf .git && git init`
before the first commit. Block names in this file (`hero`, `cards`, ...)
stay the same; only their prefix changes.

### 3. Propose two directions, and wait

```sh
composer design -- --directions
```

prints the five directions (editorial, crafted, bold, quiet, technical),
the three home arcs (story, showcase, direct) and the font library. Pick
the **two** that fit the brief best and propose them to the owner, each
with:

- one sentence on why it fits this business;
- the brand colour you would use, and where it came from (the brief, the
  logo, the trade);
- the arc for the home page, and the two sections only this site would
  have (step 5).

Then **wait for the owner's pick.** Never choose for them, and never
proceed on a direction they have not chosen, even when one looks obvious.
If they reject both, ask what they disliked and propose two more
(different directions, or the same with other colours, type or arc).

### 4. Land the design

Write an answers file with what the owner chose, then apply it:

```json
{
	"site": { "name": "Hearth & Vine", "business": "A farm-to-table restaurant in Portland.", "action": { "label": "Book a table", "url": "/visit/" } },
	"direction": { "name": "crafted", "why": "A warm serif and images beside the words suit a place sold on care and sourcing." },
	"voice": "Warm and specific, about food and place, never adjectives.",
	"palette": { "primary": "#7a3b1d", "accent": "#5f7a3a" },
	"header": { "action": true },
	"home": {
		"arc": "showcase",
		"entries": [
			{ "id": "open", "block": "hero", "layout": "cover", "job": "Show the dining room, with booking up front." },
			{ "id": "work", "block": "gallery", "job": "Plates from this week." },
			{ "id": "signature", "block": "season-menu", "job": "This season's menu, by course." },
			{ "id": "paths", "block": "cards", "job": "Send visitors to Menu, Visit and About." },
			{ "id": "proof", "block": "farm-list", "job": "The farms behind the menu." },
			{ "id": "ask", "block": "cta", "job": "Book a table." }
		]
	},
	"pages": [
		{ "slug": "menu", "title": "Menu", "purpose": "The season's menu." },
		{ "slug": "visit", "title": "Visit", "purpose": "Address, hours, booking." }
	]
}
```

```sh
composer design -- --answers=answers.json --apply
```

Anything the answers leave out comes from the direction's defaults; put a
key in the answers to override one (`type.display`, `rhythm.density`,
`shape.radius`, `motif`, `footer.layout`, ...). A person can run
`composer design` with no arguments and answer the questions instead.

The answers file is the input and `design.json` the output: the check
reads only `design.json`, and re-running `--answers` rebuilds it. A
relative path is read from the folder you typed the command in.

- **Colour scheme.** `palette.scheme` is `light-dark` (light, with a
  switch), `light` (no dark palette) or `dark` (always dark on screen and
  in the editor, no switch; it prints light). For a dark site use `dark`,
  and put hand-picked colours in `palette.dark_roles`, never dark colours
  in `palette.roles` (the check fails on a dark `roles.base` unless the
  scheme is `dark`).
- **Choose every layout.** The header, footer and hero each get a reason in
  your proposal, even when you keep the direction's default ("bar, because
  the shop button must always be visible"). A default kept without a
  reason is a layout nobody chose. Read the footer with the end of the
  home page: a `statement` footer is itself a closing ask, so a home
  page whose last section is a `cta` band says the same thing twice in a
  row. Pick a `compact` or `columns` footer, or end home on something
  else (`--apply` warns about this pair).

`--apply`:

- writes the owned theme.json paths (palette and dark palette with the
  contrast floors met, and a note for every colour it had to move; fonts;
  sizes; spacing; widths; radii; shadows; heading style; motif) and
  regenerates `tailwind.css`;
- copies the chosen fonts and their licences into `assets/fonts/`
  (`composer design -- --prune` then deletes the ones no longer used);
- sets the header and footer layouts in `parts/`;
- scaffolds `pages/home/index.php` from `home.entries` while the home page
  is still the boilerplate's, and creates missing pages, with
  `[write: ...]` markers where copy goes. It never rewrites a page after
  that; to change the story later, edit the page and the seed together.

Read what it prints: the colour notes, and the list of what is left.
Commit `design.json`, `theme.json`, `tailwind.css` and the fonts together.

### 5. Build what only this site has

Every `home.entries` item whose `block` is not one of the kit's (`hero`,
`section`, `features`, `cards`, `faq`, `cta`, `media`, `steps`, `quote`,
`gallery`) is a block you write: `blockstudio/<name>/`, one job, every
field declared with a `default`, classes written literally in `class`
attributes, the structure of the nearest existing block. A restaurant's
menu by course, a studio's project index, a practice's case list, a shop's
range. **A site needs at least two of these on its home page** (the check
fails with fewer): the kit alone builds the boilerplate again. The check
counts folder names; it cannot tell a new idea from a kit block drawn
again. That part is judged in review, by this rule: a block counts when
the kit has nothing that does its job (a repair ticket, a menu by course).
A kit block with new styling or one extra line (a checklist that is
`steps` with ticks, a card grid with a price) is a variant and does not
count. In the pull request, name the block that carries the site's
difference. If one of the two is a variant, list it under failed in the
report ("second own block is a variant of `steps`"), and either replace
it with a new idea or let the owner accept it; never report the build as
passing on that rule.

Content shown on more than one page (a product range on the home page and
its own page, the booking steps on the home and Book pages) lives once:

- in a block of the site's own, as the defaults of its fields, which both
  pages place without attributes; or
- in a pattern, `bs-patterns/<name>/` (a section and its blocks, kit
  blocks included), placed in each page with
  `<block name="core/pattern" slug="blockstudio/starter-<name>" />`. The
  check reads a placed pattern as the sections inside it, so the home
  page's story still matches the seed.

Two hand-kept copies drift. Kit blocks keep their items inline, so kit
content on two pages always goes in a pattern. Example: the direct arc
puts the booking `steps` on home and the Book page needs them too. Write
`bs-patterns/booking-steps/` (a `section` band holding the `steps`
block) and place it in both pages; or, if home only needs the gist, make
home's entry a short summary that links to the Book page. No check
requires a section on home: the home story is the seed you wrote, so if
it and "lives once" pull apart, change the seed or share the content.

Then compose the rest of each page, reaching for things in this order:

1. **The kit blocks**, inside `<bs:starter-section>` bands:

   | Block | For | Fields |
   | --- | --- | --- |
   | `section` | a full-width band around other blocks | `tone` (base, surface, contrast, primary), `width`, `space`, `layout` (stack, split with `rail` and `railText`), `motif` |
   | `hero` | the page's opening, once, first | `eyebrow`, `heading`, `text`, `level`, links, `layout` (stack, split, cover, statement), `image`, `imageLabel`, `side` |
   | `features` | up to six short facts in a grid | `heading`, `items` (title, text) |
   | `cards` | linked teasers, optional images | `heading`, `items` (image, title, text, link), `columns` |
   | `media` | image and words, rows alternating | `heading`, `items` (image, imageLabel, heading, text, link), `start` |
   | `steps` | a numbered process | `heading`, `items` (title, text) |
   | `gallery` | two to six images | `heading`, `items` (image, caption) |
   | `quote` | one real quote, attributed | `quote`, `name`, `role` |
   | `faq` | questions that open, no JavaScript | `heading`, `items` (question, answer) |
   | `cta` | one ask, centred | `heading`, `text`, `primary`, `secondary` |

   `/stylebook` (logged in) shows every layout of every one, in this
   site's tokens.
2. **Patterns** in `bs-patterns/` (`hero`, `cards`, `faq`, `cta`, `text`),
   copied into the page and rewritten.
3. **Core blocks** as plain HTML (`<h2>`, `<p>`, `<ul>`, `<table>`) or
   `<block name="core/columns">`; styled by theme.json.

Blocks the templates already place, so a page never needs them:
`site-header`, `site-footer`, `brand`, `theme-toggle`, `list-intro`,
`author-intro`, `category-intro`, `tag-intro`, `date-intro`, `post-meta`,
`post-nav`, `empty-state`, `search-form`, `attachment`, `stylebook`,
`placeholder`.

After adding blocks or pages: `composer agents`, and commit
`docs/blockstudio-contract.md`.

### 6. Pages and navigation

- `pages/home` is the front page and `pages/blog` the posts page; keep
  those names. Delete `blog` only if the site has no posts, and say so.
- Keep `pages/stylebook` (private; it is how the owner checks the design).
- Inner pages carry the direction too: open with a `hero` in the seed's
  hero layout or a simpler one, use the same bands and motif, and give
  each page at least one section that is not prose. The owner judges
  inner pages as well as the home page.
- Links go in `inc/nav.php` (`primary` for the header, `footer`).

### 7. Write the copy

In the seed's `voice`, everywhere: short paragraphs, concrete words, the
business name spelled the same way. Specific advice the brief did not give
(care instructions, timings, measurements) goes in the seed's
`assumptions` for the owner to confirm, like prices and hours. Replace every `[write: ...]` (the
check fails while one is left). Each home section does the `job` the seed
gives it.

**Images.** No stock photos, ever. Until the owner sends real ones, image
slots show the theme's placeholder (the palette and the motif, never an
empty grey box); give each an `imageLabel` or caption saying what the real
image should show, and list them in `imagery.owed` in the seed so the
pull request can name them.

### 8. Check, fix, repeat

```sh
composer check                     # theme rules (incl. the seed), unit tests, PHPCS, PHPStan
bash scripts/post-deploy.sh --path=/path/to/wordpress   # pages synced
SITE_URL=http://localhost:8080 WP_PASS=... npx playwright test tests/demo.spec.js
SITE_URL=http://localhost:8080 npm run lighthouse       # before launch, and after adding images
```

`tests/theme.spec.js` needs the test content from `tests/fixtures.sh`,
which you don't want on a site you will show anyone, and there is no undo
for it. A demo site runs `demo.spec.js` only; the full suite runs in CI or
on a throwaway install. Replace `tests/demo.spec.js` with one `checkPage()`
per page the site ships; keep `tests/theme.spec.js` (a template you add
gets one line in its list).

When the check fails on the design, the message names the cause and the
file. The fix is always in the seed or the page, never in the check:

| The check says | Cause | Fix |
| --- | --- | --- |
| `settings.x is not what design.json produces` | theme.json was edited by hand on a path the seed owns | Move the change into `design.json`, `composer design -- --apply` |
| `layout is "a" but design.json chose "b"` | a part was edited away from the seed | Change `header`/`footer` in the seed, apply |
| `sections are [...] but design.json home.entries are [...]` | the home page and its recorded story disagree | Make the page tell the seed's story, or change the entries |
| `section N has layout "a" but design.json says "b"` | a hero or section layout changed | Same: page or seed |
| `N section(s) built for this site` | fewer than two blocks of the site's own on the home page | Write them (step 5) |
| `still the boilerplate on palette and type` (or home) | the site is too close to the boilerplate | See below |
| `[write: ...] placeholders` | scaffolded copy left | Write it, or remove the section |

### How different is different

The check compares the site with `docs/baseline/boilerplate.json`, the
boilerplate's frozen fingerprint, on three axes, and fails when more than
one is unchanged:

- **palette**: the primary moved, and at least two other roles moved by
  more than a barely visible step;
- **type**: a different display or body family, or a different size
  scale;
- **home**: at least two sections differ, position by position.

Every direction differs on palette and type by construction, so a site
fails this only when the seed is forced back toward the boilerplate. It is
a floor, not the goal: two sites built from the same direction must still
read as two businesses, through their own blocks, copy, colours and
images.

### 9. Done

- `composer check` passes with no findings (no errors and no warnings).
- The browser tests pass at desktop and phone width.
- Every page from the brief exists in `pages/` and, where it should, in
  `inc/nav.php`; no `[write: ...]` is left.
- The home page tells the story in `design.json`, with at least two
  sections of the site's own, and the inner pages carry the same direction.
- The pull request has: the direction the owner picked and why, with the
  reason for each layout; the colour notes `--apply` printed; screenshots
  of the home page and one inner page at desktop and phone width, light
  and dark (in the pull request, not committed); the assumptions; and the
  gaps left for the owner (real images from `imagery.owed`, hours, prices,
  contact details).
- The report matches the files: every link destination it names is the
  one in the code, and test results are given as passed, expected
  failures (each naming the issue it waits on) and failed, never one
  "all pass". A build handed over as a zip or folder carries its evidence
  (screenshots, the test output, where to log in) or says where it is.
- A field you set that does not show on the site is recorded when you see
  it, in the assumptions and the report: the block, the field, the value
  and the page (`hero` `secondary` "See what we fix" on `pages/home`), and
  what you did instead. Without that, nobody can reproduce it.
- A test in `tests/demo.spec.js` that works around starter behaviour
  rather than checking the site (opening the menu to reach a button the
  starter hides) carries a comment starting `// Starter:` that says what
  it works around and the starter version, so it changes when the
  starter does.

## Two common shapes

**Restaurant, café, hospitality.** Directions: crafted or editorial.
Pages: Home, Menu, About (story, sourcing, people), Visit (address, hours,
booking). Home: showcase or story arc, with the menu and the sourcing as
the site's own sections. Hours, prices and the address come from the
owner: leave them marked if the brief doesn't give them.

**Professional services (law, accounting, consulting).** Directions: quiet
or editorial (technical for engineering firms). Pages: Home, Services (or
one page per service when there are few), About (people, approach),
Contact. Home: direct arc, with how an engagement runs and who is behind it
as the site's own sections. No promises of outcomes. Contact forms belong
to a forms plugin: link to the contact page and say so.

Anything else: map it onto the closest direction and arc, and propose two.

## When to ask

The direction is always the owner's pick (step 3). Beyond that, ask only
where a wrong guess is expensive to undo:

- the kind of business or the site's main goal is unclear;
- brand colours or light-only versus dark matter to them and aren't given;
- a page they clearly need can't be inferred;
- the brief asks for something the theme leaves to plugins (forms, shop,
  booking engine, SEO, analytics, consent).

Otherwise choose a reasonable option, name it in your list of assumptions,
and carry on.
