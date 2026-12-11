# Changelog

Each version: what changed for the site and why, in plain words, and how it
was checked. Newest first. The top entry's version must match `style.css` and
`STARTER_VERSION` (scripts/check.php).

## 0.15.2

- `Blocks\text()` reads a number as text. Blockstudio stores a page's
  attributes as JSON, so `lit="2"` or `columns="1"` written in a page
  reaches the block as an int, and `text()` returned '' for it: the
  block fell back to its default without a sign. Booleans and arrays
  still read as ''.
- `AGENTS.md` leads with a task map and the hard rules (#59, docs only).
- Checked: `composer check` (unit tests with three new cases in
  `BlocksTest`, PHPCS, PHPStan, `scripts/check.php`); a page passing a
  number to a block rendered with it in a local WordPress.

## 0.15.1

A second pass over every file for anything that belongs to Blockstudio
Bench rather than to a theme.

- The demo home page no longer tells a visitor to copy and rename the
  repository (Bench makes new sites): its steps and closing band now say
  how the theme is changed and checked.
- `docs/methods.md` keeps how art is made (inline SVG, tokens, one
  vocabulary) and loses the design judgement around it (what can be
  drawn, the bar a site's art has to meet, when two pages should share
  content). `docs/lessons.md` loses the lesson about copy. Both went to
  Bench's playbook and lessons.
- Checked: `php scripts/check.php`; the browser checks run in CI (the home
  page's blocks and their order are unchanged).

## 0.15.0

The theme no longer carries the tools for designing a site. Turning a brief
into a site (the playbook, `composer design` and its seed `design.json`,
the checks that compare a site to its seed, the boilerplate's frozen
fingerprint, `scripts/new-project.php` and the `reference/` folder it made)
moved to Blockstudio Bench, which already drew the first screens and is
where sites are made. The theme is a model of how a theme is built: blocks,
templates, parts, patterns, pages, tokens, its own checks and the deploy.

- Removed: `scripts/design.php`, `scripts/design/`, `scripts/new-project.php`,
  `design.json`, `docs/playbook.md`, `docs/baseline/`,
  `tests/php/DesignTest.php`, `tests/php/LifecycleTest.php`, the `design`
  Composer script, and check 16 of `scripts/check.php` (the seed, the
  design's inputs and credits, part layouts and home sections against the
  seed, the rules for a designed site, the copy measure, the distance from
  the boilerplate, `[design: ...]` stubs and `[write: ...]` placeholders).
  `reference/` is no longer excluded from PHPCS, PHPStan and the zip.
- Kept, as the theme's own: `site.json` (how people get in touch, read by
  `Starter\Site\contact()`) and `scripts/deploy.json` (the title the deploy
  sets), whoever writes them; the contrast pairs and dark palette checks.
- The docs say only what a theme needs: AGENTS.md, README.md, the runbook
  and the methods no longer refer to a seed, a playbook or a design tool,
  and the lessons about designing sites went with the tools. The demo home
  page no longer tells visitors to run the removed scripts.

A site made from an earlier version keeps its copy of the tools until it
takes this release; Bench's own tools take over from there.

Checked: `php scripts/check.php` passes; `composer test`, `lint` and
`analyse` run in CI.

## 0.14.1

A new site's theme stopped describing itself as the boilerplate. Under
Appearance → Themes, and in the release zip, `style.css` said "A file-first
Blockstudio 7 block theme … The starting point for new projects" on every
site built from it, because writing the Description was a step left to do by
hand that nothing checked. `composer design -- --apply` now writes it from
design.json `site.business` ("The theme for Ash & Tallow: a small
workshop …"), and only while it is still the starter's words, so a
description someone wrote stays.

`--apply` also warns when `site.contact` is a reserved stand-in
(`example.com`, `.example`, `.test`, `.invalid`, a 555-01xx number): a site
built from a brief without the real address otherwise ships a contact that
goes nowhere. A warning, not a failure, so a site can still be tried before
the owner gives the real one.

Checked: new DesignTest cases for both, and LifecycleTest's first apply now
expects the site's own Description.

## 0.14.0

The theme no longer carries a design studio. Drawing first screens, the
roll, the references and the owner's pick belong to Blockstudio Bench;
the theme is the model of how a theme is built, and keeps only what it
needs to take the pick.

- **Removed:** `--roll`, `--refs`, `--more` and `--pick` from
  `composer design`, `npm run studio`, `scripts/design/studio.mjs`,
  `docs/design/brief.md`, and the roll, prompt, reference and licence
  code in `scripts/design/lib.php` with its tests. Running one of the old
  commands now shows the usage.
- **Kept:** `--answers` still records `docs/design/studio.json`'s `seed`
  and `picked` as `design.json` `roll`; `--credits` and the check still
  read `docs/design/lineage.json`. Neither file is needed for a design the
  owner gave directly.
- Playbook step 3, `AGENTS.md`, the README and the lesson on what a
  designer looks at say the studio is Bench's and nothing more.

Checked with `php scripts/check.php`; PHPUnit (the lifecycle test now
hands over a studio.json and lineage.json as Bench writes them), PHPCS
and PHPStan in CI.

## 0.13.0

The design studio moves to Blockstudio Bench. Bench now makes each site's
folder and runs the studio around it: the brief, the run, the references,
the drawing, the measuring and the owner's pick. That work never touched
the theme and never shipped, and keeping it here meant every site carried
its own frozen copy while Bench followed its file formats from outside.

- **What the theme takes now** is the pick, as two files:
  `docs/design/studio.json` (read by `--answers` into `design.json`
  `roll`) and `docs/design/lineage.json` (read by `--credits` and the
  check). Their shapes are unchanged, so a run from either tool lands
  the same way.
- **The old commands still work through 0.13.x**, so a run already
  started can finish: `--roll`, `--refs`, `--more`, `--pick` and
  `npm run studio -- render` each print where they moved first. They are
  removed in 0.14.0, with `docs/design/brief.md`, `scripts/design/studio.mjs`
  and the studio half of `scripts/design/lib.php`.
- Playbook step 3 says what Bench does and what reaches the theme;
  `AGENTS.md` and the README say the same.
- The contact sheet counted references with a field 0.12.0 stopped
  writing; it reads the new ones.

Checked with `composer check` and the studio commands run on a throwaway
studio (each prints the notice, then does what it did).

## 0.12.0

The studio stops screenshotting other people's websites. What its
designers look at now comes from the business itself and from open
collections, each item's rights checked and every input recorded.

- **`composer design -- --refs --studio=DIR`** replaces
  `npm run studio -- refs`. A reference names a collection and an object
  id (the Met, the Art Institute of Chicago and the Cleveland Museum of
  Art, whose APIs were checked live), never a URL: an entry with `url` is
  refused before anything is fetched. Each object's own rights field is
  read (`isPublicDomain`, `is_public_domain`, `share_license_status`) and
  passed only for CC0, public domain or CC BY; non-commercial,
  no-derivatives, all rights reserved, unknown and a record without the
  field are refused. Images are fetched only from the collection's own
  image host.
- **The owner's material comes first.** A studio has `owner/` and
  `owner/owner.json`: each file says what it shows, who took it and how it
  is the owner's to give (taken by the owner or an employee, or a licence
  or assignment with a copy named). A file without a basis is refused, and
  one showing people needs releases or `redacted`. Every designer gets
  all of the owner's files and a different two collection objects; the
  critic gets everything.
- **One attribute per reference.** Each names the one thing it gives
  (colour, type, density, composition, motif, texture), why, and the
  search and rank it came from. The tool warns when one collection gives
  more than 40% of the board or more than half come from the first 20
  results.
- **`lineage.json`** records every input (rights as the collection gave
  them, licence, fetch time, file); `--pick` carries it into
  `docs/design/` (not in the release zip). The check fails on a reference
  marked as shipped, on a shipped asset without a `credit`, and on a site
  that ships credited assets without `pages/credits`.
- **`composer design -- --credits`** writes `pages/credits` from the
  fonts' licence files and the shipped entries, in the site's inner frame
  when it has one. The credits page is not judged for a section of its
  own.
- The designer and critic prompts, playbook step 3 (Gather) and step 9,
  and `docs/lessons.md` say the same. Left out on purpose: a library of
  named design traditions (a menu of looks), and image-similarity gates,
  since nothing fetched enters the theme.

Checked with PHPUnit (91 tests: the licence gate on CC0, public domain,
CC BY, NC, ND, unknown and missing fields; each collection's reader; owner
files; dealing; credits) and `php scripts/check.php`, and `--refs` run
against the three live APIs: three objects accepted, two refused for
their rights, a URL entry refused.

## 0.11.3

The studio's references are for learning from, never for copying, and
something now checks that.

- **No competitor is a reference.** The steps `--roll` prints and the
  playbook say a reference is never another business's site in the same
  trade. Sources from the trade that are not a business's own face (a
  manual, a standard, a reference article, a supplier's catalogue) may
  still be used, at most two.
- **The critic sees the references.** `npm run studio -- refs` copies
  every loaded reference to `critic/refs/`, and the critic cuts a
  candidate that follows one closely (its layout, its picture or its
  words could be taken for that page's) and names the page. Before, only
  the designer's prompt guarded against it.

References stay in the studio folder outside the theme; the site keeps
only their ids. Checked with PHPUnit and `php scripts/check.php`, and
the refs step run on a studio of four designers.

## 0.11.2

Three fixes from the first full run of the studio, which moved the
layout of the first screens and left what they showed the same.

- **Each designer is handed a different two references**
  (`npm run studio -- refs`), dealt so no two designers share a pair
  while pairs last; the record lists them under `dealt`. In that run
  every designer was given the same five, all cited the same three, and
  four of five first screens showed the diagram one reference pictured.
  The designer is also told that what a reference pictures is not its
  image.
- **The critic can send a candidate back** (`refine`) with the one change
  to make, and its words open that designer's `REFINE.md`. The only
  candidate that showed something else had been cut as "different but
  weak" for a fault one change would have mended. The critic also treats
  two survivors showing the same kind of image as one idea, and says so.
- **The one page says a monospaced face is for code.** Designers do not
  read the playbook, where that already was, and set their labels in
  one.

Checked with PHPUnit and `php scripts/check.php`; the dealing run on a
studio of four designers with three, four and five references.

## 0.11.1

The instructions catch up with the studio tools of 0.11.0, so an agent
following the playbook now uses them.

- `docs/playbook.md`, step 3: a concept is one organising idea that
  decides at least three of the first screen, the order of the page, the
  main action's treatment and the imagery. It is no longer defined as an
  object or a place, and the examples that taught every site to become a
  paper document from its trade are gone. A new part, "Draw first
  screens before you decide", is the loop in order: roll, gather, draw
  (separate processes that never read this repository's guides, or
  `prompt-only` and said so), measure, cut against the control, pick
  two. One-page sites and designs the owner supplied skip it.
- "Decide the tokens" starts from what the concept needs and from the
  thumbnail a proposal grew from, not from what an object is made of.
- `docs/methods.md`, section 7: layout geometry the utilities cannot say
  goes in the block's `style.css`; colours, spaces and type sizes stay
  tokens. Section 9 opens with one rule for each kind of imagery (a
  field of colour, type, the owner's photograph, a pattern, a drawing,
  none), with drawing as one kind among them. What can be drawn, and the
  slot for a photograph owed, are unchanged.
- The sketch file's opening comment no longer asks for "the concept's
  object" on the first screen.

Checked with `php scripts/check.php` and PHPUnit. No check, token or
block changed, so no page looks different.

## 0.11.0

Twelve proposals across six briefs came out as one page: a pale sheet, a
thin line drawing of something from the trade, the headline at the top
left with a dark button beside an underlined link. The causes were the
theme's own: one agent designing in words straight after reading every
rule, with no randomness and nothing from outside. This release adds the
tools for drawing first screens apart from the rules; the playbook is
rewritten around them in the next one.

- **A studio outside the theme.** `composer design -- --roll
  --brief=FILE` draws a seed and, for each of four candidates, three
  numeric constraints (the grid cell the headline starts in, the share
  of the first screen that is a colour field, the ratio of the largest
  type to the running text). No two candidates share a headline cell and
  each takes its other two numbers from a different quarter of the
  range. It offers no style and no list of looks. It writes a folder
  outside the theme, with a folder per process holding the site's
  brief, the one page `docs/design/brief.md` and a `PROMPT.md` the tool
  wrote, and refuses a folder inside the theme: an agent started there
  is given `AGENTS.md` before it draws. `DESIGN_AGENT` names the command
  that starts a headless agent in a folder; without it the run is
  recorded as `isolation: "prompt-only"`. A fifth process, the control,
  draws the page anyone would make, to be measured against. `--more`
  rolls a second round, once; `--pick` keeps the run in
  `docs/design/studio.json`, and the picked candidate's seed is carried
  in `design.json` as `roll` the way `origin` is.
- **`npm run studio`** (`scripts/design/studio.mjs`; Playwright and axe,
  no new dependency). `refs` screenshots each reference in the studio's
  `refs.json` and hands the pictures to the designers; a page that does
  not load is marked and the run goes on. `render` draws every
  candidate with the two device profiles of `playwright.config.js`,
  cuts the ones that fail contrast, scroll sideways on the phone or
  keep the marked action off the phone's first screen, marks one whose
  fonts did not load as unmeasured, and writes a contact sheet for the
  owner and one desktop-and-phone pair per candidate for the critic.
- **A colour used only as a ground need not pass as text.** Seven
  contrast pairs are always required: text and secondary text on the
  page and on the quiet band, the words on `primary` and on `accent`,
  and `primary` on the page at 3:1 for the focus ring. `primary` and
  `accent` on `base` and `surface` are required once theme.json's
  styles or a block set that role as a text colour
  (`Design\required_contrast()`); the message names where. Links are
  `primary`, so those pairs stay required until a design sets links in
  another role. Before, a bright accent meant as a field was refused at
  `--apply` until it was dull enough to be text nobody set. No floor
  changed, and the browser run still measures every page with axe.
- **The tool no longer teaches one kind of concept.** The message for a
  missing `concept.idea` gave a paper object as its example, and the
  playbook's sample answers were a design; both now describe the fields.

No stored value changes; an existing theme.json that holds the ten pairs
still passes. Checked: PHPUnit, 72 tests (a roll repeats from its seed
and spreads its candidates; a ground colour is accepted and the same
colour as link text is refused, in theme.json and in a block's class or
stylesheet; a designer's prompt names nothing about the theme;
`LifecycleTest` rolls a studio, is refused one inside the theme, picks,
and finds the roll in `design.json` after the apply); `scripts/check.php`;
`studio.mjs` run by hand on five thumbnails made to pass, fail each
measurement, load a missing font and be absent, and on one reference
that loads and one that does not.

## 0.10.4

What two more rounds of design proposals showed, all four proposals
across both: the same third typeface in every site, the same home page
outline in both proposals of a round, the same opening, a likeness drawn
where the method cannot draw one, the main action twice on a phone, and
one round sketched on a release two versions old without anyone knowing.

- **The project knows its release.** `scripts/new-project.php` writes
  `origin` (the repository and the version) into `design.json`;
  `--apply` keeps it. `composer design` prints it on `--sketch` and
  `--answers`, and says when GitHub has a newer release (one request,
  3 s timeout, silent on failure, none with `DESIGN_OFFLINE` set). The
  playbook (step 2) says to start from the latest and bring changed
  rules in before sketching. Checked: `LifecycleTest` asserts the origin
  after new-project and after the first apply (run offline).
- **`mono` is for code.** The playbook says the third family is what
  theme.json sets `<code>` in, not a label face, and a system stack
  will do; the sketch file's `--mono` says so too. Every proposal had
  been setting its small labels in monospaced capitals because the
  family was there.
- **Each proposal decides its own home outline.** The sections, their
  order and their number are part of the design (playbook, step 3).
- **The opening's arrangement is a decision** (playbook, step 3), and on
  a phone the drawing stays on the first screen and the opening does not
  repeat the header's action (methods, section 6).
- **Art is a diagram, not a likeness** (methods, section 9, "What can be
  drawn"): what one stroke on a coarse grid can draw, three questions to
  ask first, and a designed, captioned slot for the photograph owed when
  the object can only be shown as a likeness.

## 0.10.3

What else the site built on 0.10.0 showed. Its home page was its own;
its inner pages were a title, a column of prose with the right half
empty, and a home section placed again, because every move of its
concept was on the home page or in the header. Its contact address was
typed into three blocks' defaults. And the Lighthouse budget allowed two
font files where the playbook asks for three families.

- **The concept reaches an inner page.** A designed site's seed needs
  one move whose `where` is a page and whose block that page has of its
  own: not a home section placed again, and not the title or text column
  every inner page stands in (`concept.moves has none on an inner
  page`). A site whose other pages are all `plain` is exempt. The
  playbook (step 3) asks for it, the sketch file `--sketch` starts asks
  for the top of that page below the home page, and `--apply` places the
  move's block in a page it scaffolds.
- **The contact lives in one place.** `--apply` writes the seed's
  `site.contact` to `site.json`, which the release zip carries, and
  blocks print it with `Starter\Site\contact()` (`inc/site.php`: the
  method, the value and a ready `href`: `mailto:`, `tel:`, the form's
  page). The check fails a designed site whose `site.json` differs from
  the seed, or whose blocks or parts type the value themselves. Methods,
  section 8, shows the call.
- **Three font files.** `tests/lighthouse-budget.json` allows three font
  requests (still 100 KB together), one per family; the playbook says so
  where it asks for the three families.

Checked: PHPUnit (68 pass: new tests for the inner-page rule, the
contact in one place and `inc/site.php`'s links; the lifecycle test
reads `site.json` after the first apply); `scripts/check.php`; a scratch
project from `new-project.php` refused a proposal with no inner-page
move, scaffolded the move's block into a new page, and failed a block
that typed the address and a `site.json` edited away from the seed.

## 0.10.2

Three small things a site built on 0.10.0 ran into.

- **Sketches are not analysed.** `composer analyse` read the proposal
  sketches in `docs/design/` as theme markup, so a class name a sketch
  made up (`order-head`) failed as an unknown Tailwind utility.
  `docs/**` joins the paths Blockstudio's PHPStan leaves out; sketches
  are drawings for the owner, not code that ships.
- **`npm run lighthouse` on a local HTTPS site.** It had no way to
  accept a local site's self-signed certificate, so it could not run
  against the sites local tools set up. It now honours
  `IGNORE_HTTPS_ERRORS=1`, as the browser checks already do.
- **Lettering in a drawing.** A site's plan drawing labelled its parts
  inside the SVG, and on a phone the labels shrank with the drawing
  until they could not be read. Methods, section 9: words a visitor
  needs go in HTML beside the drawing; lettering inside it is texture.

Checked: `scripts/check.php`, `node --check tests/lighthouse.mjs`, and CI (lint, analyse, PHPUnit, browser checks).

## 0.10.1

What the first site built on 0.10.0 showed. It read as its own site: its
own header, type, drawn art and voice, and it matched the sketch the
owner picked. What still looked familiar was the layout, and that came
from these instructions, so they change. Its tooling failures were the
boilerplate's, so those are fixed.

- **The layout is decided per site.** Methods, section 7, taught one
  arrangement for every block (a full-width ground with a centred
  column), and every block of the site used it: a stack of identical
  bands with a heading at the top left. It is now one arrangement among
  others, used where it is the concept's. The playbook asks each
  proposal for at least one move about how the page is laid out, drawn
  in the sketch, and for the headline and the concept's object to share
  the opening's first screen at both widths; step 5 adds a look at the
  page with the words blurred. The sketch file `--sketch` starts says the
  same.
- **Content once, shown once.** A summary placed on the home page and
  again at the top of the page that covers it in full had the same steps
  said three times on one page. Methods, section 8: the full page shows
  the full version, and the summary links to it.
- **A page's words are in the page.** The site's home page was four bare
  block tags with every word in `block.json` defaults, out of reach of
  the `[write: ...]` check and of whoever edits `pages/`. Playbook step 7
  and methods section 2: defaults are for content two pages share.
- **`composer test` passes in a project.** Five tests failed in the site:
  two read the project's own theme.json and expected the demo's colours,
  dark palette and font; the lifecycle tests ran `new-project.php` on a
  theme that was already a project; and the stand-in for WP-CLI used a
  default value that the bash macOS ships reads differently. The design
  tests now lay known values over theme.json, the lifecycle tests skip
  outside the boilerplate (with the reason), and the stand-in avoids the
  construct.
- **`npm run lighthouse` measures the pages a site has.** It crashed on a
  site without the test fixtures, reading timings from a 404. A page that
  does not load is now listed as not measured, with the reason, and the
  run fails only if nothing was measured or a measured page is over
  budget.

Checked: `composer test` passes here and in a scratch project made by
`new-project.php` with a light-only palette, a new primary, a
`scripts/deploy.json` and a `set` seed (61 pass, 3 skipped); Lighthouse
run against a static server with `/fixture-comments/` missing lists it
as not measured and measures the rest; `composer check`.

## 0.10.0

The codebase had filled with opinions on what to design: seven
directions, six home page outlines, a library of fourteen fonts, and
named presets for the page ground, buttons, corners, shadows and rhythm.
Each time sites came out alike, more was added to pick from, and sites
built from the same list shared it. All of it is gone. A site's look is
now decided for that site, from instructions, and the tools only check.

- **Removed:** `scripts/design/directions/`, `scripts/design/arcs.json`,
  `scripts/design/fonts.json` and the font library beside it, the
  question-and-answer mode of `composer design`, `--directions`, and
  every derivation: palettes from one colour, sizes from a ratio, spacing
  from a density, corners, shadows and buttons from a name. About 2,500
  lines of code, data and their tests, and 1.3 MB of fonts.
- **The seed holds no colour, font or size.** `design.json` is what the
  site is about and how it is put together: the concept, the header and
  footer blocks, the inner pages' frame, the home page's sections, the
  pages. `theme.json` is the one place a value lives, with no second
  copy to keep in step.
- **A proposal carries its own tokens.** An answers file has `tokens`, in
  theme.json's shape; `--sketch` shows them and `--answers --apply` lays
  them over theme.json. A proposal with a name missing or a pair below
  its contrast floor is refused whole, and nothing is written.
- **The tools check names, not values.** theme.json must give a value to
  every name the blocks read: nine palette roles in each scheme, the
  contrast pairs blocks set text in, three font families with their
  files present, six sizes, six spacing steps, four radii, two shadows.
- **`docs/playbook.md` says how to decide.** "Decide the tokens" explains
  what each value is for and where a choice comes from (what the
  business already has, what the concept's object is made of), how to
  bring in any open-licence font, and that a home page's sections and
  their number come from the business. The "two common shapes" section,
  which suggested a look per trade, is gone.

**Existing projects.** Nothing in theme.json changes. A seed written
before this version loses its `direction`, `palette`, `type`, `rhythm`,
`shape` and `motif` keys on the next `composer design -- --apply`, which
says so; the check asks for that until then. A value is changed in
theme.json from now on, followed by `composer tokens`. An adopted theme's
tokens are not checked.

No visual change to the demo site. Checked: `composer check` (64 unit
tests; the removed ones tested the derivations). The lifecycle test runs
the tools on a throwaway copy: a proposal with failing contrast and one
with no tokens are refused and write nothing, a sketch changes nothing,
an applied proposal's tokens reach theme.json and tailwind.css, an old
seed is cleaned on apply with theme.json byte for byte the same. The
browser suite passes on the demo.

## 0.9.9

The second half of widening what a site can be: more type, directions
that are not light-with-a-switch, and home pages that are not funnels.

- **Six more fonts, fourteen in all.** Playfair Display (a high-contrast
  display serif), Source Serif 4 (a reading serif), Bitter (a slab),
  Oswald (a condensed grotesque), Instrument Sans (a humanist sans) and
  Spline Sans Mono. All variable, Latin, SIL Open Font License, with the
  licence beside each. They sit in `scripts/design/fonts/`, which the
  release zip leaves out: a site ships only the fonts its seed names.
- **Two directions.** `night` is always dark (no switch, prints light)
  and `print` is light only. Every direction used to default to light
  with a dark switch, so almost every site was.
- **Three home arcs that are not funnels.** `front` (one lead, then many
  things of unequal size), `catalogue` (one object large, then the whole
  range) and `notice` (the whole message on the first screen, then only
  what a visitor needs to turn up; three sections). The first three arcs
  all walked a visitor down to one ask.
- `composer design -- --directions` prints each direction's ground,
  scheme and button.

No change to the demo site or to an existing project. Checked: `composer
check` (135 unit tests; new ones hold every font to its files and
licence, the directions to covering every scheme, and the arcs to not
all ending on the ask). A sketch was written from each new direction in
a throwaway project, with its fonts and palette.

## 0.9.8

Sites built from the same direction shared more than they should: every
derived palette had the same lightness, every site the same button, and
the accent could only be a text colour. The seed now decides all three.

- **`palette.ground`: how light the page is.** `crisp` (what every
  palette was), `paper` (a toned sheet) or `stark` (pure white and
  black, rules as dark as the text). The dark palette follows. Each is
  derived to pass every contrast pair, with any neutral and any brand
  colour (unit tested across all of them).
- **`on-accent`, a ninth palette role.** The colour for words on the
  accent, so the accent can be a badge or a band (`bg-accent
  text-on-accent`). Derived as whichever of the page and text colours
  reads better on the accent; the pair is in `custom.contrast`, so the
  check and the stylebook hold it to 4.5:1.
- **`shape.button`: what every button is.** `solid`, `outline`, `pill`
  or `underlined`, with single values overridable in
  `shape.button_values`. The seed now owns theme.json
  `styles.elements.button` and `styles.typography.lineHeight`
  (`type.leading`). Button colours stay palette variables, so a band
  that inverts the palette still inverts its buttons.
- **Directions set them.** Each direction has a ground, a button and a
  leading of its own, so two sites from different directions no longer
  share a page colour and a button.

The demo site is unchanged: it stays `crisp` and `solid`, and its button
gains only a zero-width border. **Existing projects:** the check reports
`settings.color.palette` as drift until `composer design -- --apply`
adds `on-accent`. A designed site (`status: "set"`) also gets its
direction's button and leading on that apply; set `shape.button` to
`solid` and `type.leading` to `1.6` first to keep what it has. An
adopted theme keeps its own button and leading unless its seed names
them.

Checked: `composer check` (127 unit tests; new ones cover every ground
with every neutral and three brand colours in both schemes, on-accent,
each button and the adopted case). In a browser, the demo was applied
with each button and ground in turn and its pages passed axe at both
widths, including buttons on inverted bands; then the full suite on the
demo as shipped.

## 0.9.7

From a third outside review of the design tools. Four small things it
found that were true; its larger proposals (how palettes are derived,
more fonts, page shells) are the owner's choices and are not in this
version.

- **A sketch shows type at the size the site will.** `--sketch` wrote
  each font size at its desktop value, so a proposal looked at on a phone
  had its largest headings up to two-thirds too large, and the owner chose between
  proposals on a picture the build would not match. Fluid sizes are now
  written as the `clamp()` WordPress prints (smallest at 320px, largest
  at 1600px).
- **Every page is checked for sideways scroll.** `checkPage()` fails a
  page wider than its window, at desktop and phone width. Nothing else
  in the suite notices a header that does not fold or a fixed width
  (`docs/lessons.md`).
- **Directions no longer name layouts of the reference blocks.** Each
  direction file carried a header layout, a footer layout and a hero
  layout that a designed site's seed dropped at once. They read as a
  recommendation for the reference header and hero, which a site does
  not use, so they are gone. A direction is type, colour, rhythm and
  shape.
- **`docs/methods.md` says which spacing is which.** Rhythm tokens
  between things, Tailwind's numbers only for small fixed sizes inside
  one control. Tailwind's spacing scale stays on purpose: the theme's
  own controls use it.

No visual change to the demo site. Checked: `composer check` (87 unit
tests, one new for the sketch sizes), and the browser suite on a local
install with the new assertion (98 passed, 2 skipped).

## 0.9.6

From a second outside review, which ran the tools the way an author does.
Three commands reported success when they had lost work or could not
know the result.

- **`composer design -- --apply` never writes over a home page someone
  edited.** It decided the home page was still the boilerplate's by its
  sections and their order, so a page with one heading changed, in a
  theme that was then adopted and applied, came back as placeholders. It
  now scaffolds the home page only in a new project, only while the file
  is byte for byte the one `scripts/new-project.php` left (design.json
  holds its hash until the first apply), and never in an adopted theme.
- **A site installed from the release zip gets its title.** The deploy
  read the title from `design.json`, which the zip leaves out. `--apply`
  now writes it to `scripts/deploy.json`, which the zip carries, and the
  check fails a designed site whose file disagrees with its seed.
- **The deploy does not call an unknown result done.**
  `scripts/post-deploy.sh` counted zero changes when the sync printed
  something that was not its report, and treated a failed settings lookup
  as "prerendering off". It now checks every stage and stops with the
  stage named and what had already been written. The failure message no
  longer promises that nothing changed.
- **The tools are tested by running them.** `tests/php/LifecycleTest.php`
  runs new project, apply, edit and apply again on a throwaway copy, and
  an adopted theme; `tests/php/DeployTest.php` runs the deploy against a
  stand-in for WP-CLI. Both fail on 0.9.5.
- **A designed site says how people reach it.** `site.contact` was a
  warning; a seed without it can no longer be applied (`none` is an
  answer). The playbook adds one browser test of the site's main task,
  followed from the home page on a phone.
- **A light-only site passes the theme's tests.** Two tests expected a
  dark page after a visitor chose dark, which a site with one palette
  never shows. They keep their other assertions for every scheme.
- **Proposals and page length (playbook).** The two proposals use the
  same headline, action and evidence, and each says what a visitor sees
  first and why it helps. A section is proposed only with the owner's
  fact that supports it; an arc is a list of questions, not a count.
- `docs/runbook.md` lists the site's title and the front page among what
  a deploy sets.

Not taken from the review: building and testing the release zip in CI
before publishing, and a second WordPress version in CI. Both add a job
to every run for cases the two new tests now cover without WordPress.

Checked: `composer check` (86 unit tests, PHPCS, PHPStan). The new tests
fail on the old scripts (7 failures) and pass on the new. Browser suite
on a local WordPress: 98 passed, 2 skipped.

## 0.9.5

- **The stylebook list leaves out the home page's opening.** 0.9.3 listed
  every block the seed names on `pages/stylebook`. The opening carries
  the home page's `<h1>`, so the stylebook had two and
  `tests/theme.spec.js` failed on it. `--apply` no longer lists it.
- The stories in `docs/lessons.md` and this file no longer name the kind
  of business a test build was for.

Checked: `composer check`; on a scratch project the stylebook test failed
with the opening listed and passed with it off the list.

## 0.9.4

Three small things from an outside review that two rounds of proposals
bear out.

- **A sketch file that is ready to draw in.** `composer design --
  --sketch` wrote an empty HTML file, and each proposal began by typing
  the same lines. It now starts with short names for the tokens
  (`--ink`, `--primary`, `--display`, `--m`), a reset, and the concept's
  moves as comments. Nothing in it decides a look. An existing sketch
  file is still left alone.
- **Sketches are compared like for like.** The playbook says both
  sketches are shot at the same two widths, and every move that is in the
  header or on the home page is drawn in its sketch. A written rule:
  no script can read a drawing.
- **The report says what was hard.** The playbook's list for the pull
  request gains the moves that were difficult to build and anything the
  boilerplate made the build work around. 0.9.3 came from exactly that
  list.

Checked: `composer check`; a scratch project's `--sketch` output opened
in a browser with its fonts and colours applied and no console errors.

## 0.9.3

What the first site built with its own blocks throughout found in the
boilerplate. It passed every check with eight blocks of its own, and five
things it had to work around or went without belong here, not in each
site.

- **The brand and the light and dark switch look like the site.** The
  `brand` component set its own bold sans at one size, so every site's
  name looked the same until its header overrode it in CSS. It now sets
  no type or colour: the name is written in the font, size, weight and
  colour of the block that renders it. The `theme-toggle` component was a
  pill whatever the site's shape, with the browser's own button font; its
  corners are now the radius tokens and its words take the font and
  weight around it. The reference header and footer set the brand's type
  themselves, so the demo's brand looks as it did.
- **Inner pages have a frame of the site's own.** `--apply` scaffolded
  each inner page as a bare heading and a paragraph, on a template that
  prints no title. The seed now names a title block and a text column
  (`inner.title`, `inner.body`; `page-title` and `page-body` unless the
  answers name them). `--apply` writes both as working stubs (the title
  prints the page's `<h1>`, the column holds its words) and scaffolds
  each page inside them. Being on every page, they do not count as the
  section of its own that the check asks each page for; before, a page
  made of only those two passed. A seed without `inner` is checked as
  before.
- **The site's title comes from the seed.** `scripts/post-deploy.sh` sets
  the WordPress site title from `site.name` when the design is the
  site's own (`status: "set"`), so the browser tab and the brand say the
  business's name on a fresh install. A title changed in wp-admin is put
  back on the next deploy: change it in design.json.
- **How people get in touch is asked for.** `site.contact` (`method`:
  email, phone, form, address or none; `value`) is in the seed, the
  questions and the playbook's "When to ask". `--apply` warns while it is
  missing; nothing fails on it.
- **The stylebook shows the site's blocks.** `--apply` lists each block
  the seed names (not the header, footer or page frame) on
  `pages/stylebook`, under the tokens, once. The playbook asked for this
  by hand and it was the step that got skipped.
- `docs/methods.md` says to look at the header at 390 pixels wide before
  moving on, and describes the inner pages' frame. `docs/lessons.md` has
  the story.

Visual change, demo site: the light and dark switch has the theme's soft
corners and font in place of a pill in the browser's font. Nothing else
moves.

Checked: `composer check` (27 blocks, 76 unit tests with two new ones
for the page frame and the contact field, PHPCS, PHPStan). Browser suite
on a local WordPress: 96 passed, 2 skipped, and the 2 About page tests
that failed on a page template left behind by the scratch project passed
once it was cleared. A scratch project from `scripts/new-project.php`
with a sample answers file: `--apply` wrote `page-title` and
`page-body`, scaffolded four pages inside them and listed four blocks on
the stylebook; the pages rendered with one `<h1>` each; the first deploy
set the title and the second left it alone; lint and PHPStan passed on
the stubs.

## 0.9.2

The third of three from the plan behind 0.9.0: the art method. Sites built
before it filled every image slot with the same hatched box, because that
was the boilerplate's own answer and the only one it showed.

- **A worked example of drawn art.** `demo-art` is a component with two
  scenes about what this boilerplate does (a folder tree becoming a page;
  one token feeding many surfaces), drawn as inline SVG whose every colour
  is a token class (`fill-primary`, `stroke-contrast`). One drawing serves
  the light palette, the dark palette and print. The `media` block gains
  an `art` field per row and renders the scene where a row has no image;
  rows without one still show the placeholder.
- **The method is written down** in `docs/methods.md`, section 9: inline
  SVG in a block, colours through token classes, one vocabulary of stroke
  and shape, a small whole-number grid, decoration hidden from screen
  readers, `data-art` on the frame. The playbook states the bar for a
  site's art: it comes from one of the concept's moves, appears in at
  least two places on the home page in different forms, reads the
  palette, and is in the sketch the owner picks from. No check measures
  it; the owner judges it at the sketch and at the finished page.
- `scripts/new-project.php` moves `demo-art` to `reference/` with the
  other examples. It is the demo's art and belongs to no other site.

Visual change: on the demo home page, the two rows under "Two ideas carry
the rest" show the drawn scenes where the placeholder was.

Checked: `composer check`; the browser suite at desktop and phone width
(98 passed, 2 skipped), with a new test that the home page shows both
scenes and that the drawing's primary fill changes with the dark palette.
`npm run lighthouse` with the art in place: all three pages within
budget, home at performance 100, accessibility 100, layout shift 0. The
two scenes add about 3 KB of markup to the home page, and no request.

Not in this version: what the first proof build finds. The plan put it
here; it follows once that site is built on 0.9.2.

## 0.9.1

The second of three from the plan behind 0.9.0: the instructions. Nothing
changes on a running site.

- **`docs/methods.md`: how a block is made here.** Nine methods (one job,
  fields with defaults read through the helpers, classes written out and
  variants by data attribute, every value a token, no JavaScript needed,
  the header's landmarks, full width, content once, drawn art), each
  shown where a reference block uses it, with five screenshots in
  `docs/methods/`. It replaces the menu of blocks to reach for: an agent
  reads how, and designs what.
- **The playbook's block step points at it** and gives an order of work:
  the header, the home page's opening, the blocks the concept's moves
  name, then the rest, then a look at the page beside the sketch the
  owner picked. The stub `composer design` writes and the README in
  `reference/` point there too.
- **A reference block copied and renamed fails the check.** A site block
  with the same elements in the same order (0.90 or more alike) and the
  same classes (0.70 or more in common) as a reference block is reported
  with the block it came from. The rule is narrow on purpose. Measured on
  the six blocks three earlier sites wrote, none came near it, and the
  two most alike reference blocks score 0.86 and 0.49; it does not judge
  whether a site looks like the boilerplate, and its docblock says so.
  `docs/lessons.md` has the story.

Checked: `composer check` (74 unit tests, three new: a renamed copy of
`cards` is caught, `cards` and `features` are not copies, PHP is left out
of the measure). In a scratch project, a copy of the reference `cards`
under a new name failed the check with the block named, and the same
project with blocks of its own passed.

## 0.9.0

Three sites built with the design step passed every check and still read
as this theme in three skins: the same header, the same opening, the same
stacked bands and footer, with two blocks of their own inside. The cause
was the method, not the agents. The seed chose among the boilerplate's
layouts, and its blocks were the parts a site was assembled from. This
version changes what a site is built from. It is the first of three; the
instructions (0.9.1) and the art method (0.9.2) follow.

- **The boilerplate's blocks are examples, not parts.**
  `scripts/new-project.php` now moves the content blocks (`hero`,
  `section`, `features`, `cards`, `media`, `steps`, `gallery`, `quote`,
  `faq`, `cta`), `site-header`, `site-footer`, `placeholder` and the
  patterns to `reference/`. WordPress and Blockstudio do not load that
  folder, the release zip leaves it out, and PHPCS and PHPStan skip it.
  It also removes the sample About page and trims the stylebook page to
  tokens and core blocks. Nothing changes in this repository's own demo
  site or in a project that already exists.
- **A design starts from a concept.** `design.json` gains `concept` (the
  idea, what stands in for photographs, what it avoids, and three to six
  moves, each with what a visitor sees, where, and the block that carries
  it), `header.block` and `footer.block`, and `reuse` (a reference block
  used unchanged, with the reason). Home entries name the site's blocks;
  the arcs in `scripts/design/arcs.json` are now jobs only.
- **New check rules for a designed site** (`status: "set"`): the header
  and the home page's opening are the site's own; at most a third of the
  home sections are reference blocks, each with a reason, and a site block
  wrapped in the boilerplate's band counts as the band; every move is
  placed where it says; a home section may not carry a reference block's
  job word for word; every other page has a section of the site's own, a
  shared one with a reason, or is `plain` with a reason; no stub is left.
  This replaces "at least two blocks of its own". `composer design --
  --adopt` now writes `status: "adopted"`, which keeps the old rules, so
  an existing site is not failed by rules it was not built under.
- **A sketch before the pick.** `composer design -- --answers=FILE
  --sketch=a` writes `docs/design/a.css` (the proposal's tokens and fonts)
  and an empty `a.html` to draw the header, the opening and one section
  in. It changes nothing else, so the owner compares two proposals as
  pictures, not as paragraphs.
- **`--apply` scaffolds the site's own blocks.** It moves `reuse` blocks
  back from `reference/`, points the header and footer parts at the seed's
  blocks, and writes a stub (with the block's job) for each block the seed
  names. A stub fails the check until it is designed.
- **Header tests fit any header.** `tests/theme.spec.js` finds the header
  by the template part, a named `<nav>`, a `<details>` or
  `aria-expanded` menu control and `data-header-action`, not by
  `starter-header` class names. It checks that a folded menu opens and
  closes on Escape, that the action is on screen on phones, and that the
  links work without JavaScript. The scheme-switch test skips when the
  seed has no switch. The preview of every boilerplate layout moved to
  `tests/demo.spec.js`, which a new project replaces. Print styles hide
  navigation by the same landmarks.
- **Fixed:** a unit test read the project's own `design.json` for explicit
  palette roles and failed in any site that derives them.
- The playbook, AGENTS.md and README describe the new flow. The full
  rewrite of the playbook around methods comes with 0.9.1.

Visual change: none on the demo site. The header's action links gained a
`data-header-action` attribute.

Checked: `composer check` here (check, 71 unit tests, PHPCS, PHPStan) and
the browser suite at desktop and phone width (96 passed, 2 skipped: the
demo header has no action). Then a scratch project: `new-project.php`,
a sketch, `--apply` with a seed naming five blocks of its own and `faq`
reused, minimal real blocks in place of the stubs including its own
header with a `<details>` menu. `composer check` passed there, and so did
the whole browser suite against it, header tests included.

## 0.8.2

The second site built on the design step (a bike repair co-op, Bold
direction) passed every check on the first run, and the 0.8.1 fix for
relative `--answers` paths worked from a linked folder. It found three
more things in the boilerplate.

- **The header's action button stays on screen on phones.** In the bar
  and centred layouts it sat only inside the Menu dropdown below the lg
  breakpoint, and in the minimal layout it was hidden there too. A site
  that puts an action in its header has made it the one thing to do, so it
  now sits beside the Menu button at every width, in a smaller size on
  phones, and no longer repeats inside the menu. The centred layout no
  longer wraps the button onto a second line at 360px.
- **The statement hero keeps its second link.** It dropped `secondary`
  without a word; it now shows both links, as the other layouts do. The
  stylebook preview carries one.
- **Shared content can live once even when the home story needs it.** A
  theme pattern placed in a page
  (`<block name="core/pattern" slug="blockstudio/starter-x" />`) now
  counts, for the design check, as the sections inside it. Steps shown on
  the home page and an inner page go in one pattern both pages place,
  instead of two copies. The clash was between the seed's home story and
  the "content lives once" rule, not between two checks: no check asks
  for a section on home. The playbook and AGENTS.md say how, with the
  steps as the example.
- **`composer design -- --apply` warns when home ends on a cta band above
  a statement footer.** The statement footer is a closing ask itself, so
  the page asked twice in a row. It is a warning, not a failure; the
  playbook says to pick a compact or columns footer instead.
- **The playbook says what counts as a site's own block.** The check
  counts folder names; review judges the rest. A block counts when the kit
  has nothing that does its job; a kit block drawn again is a variant,
  reported as failed on that rule until replaced or accepted by the owner.
  It also asks agents to record a field that did not show on the site
  (block, field, value, page) when they see it, and to mark tests that
  work around starter behaviour with a `// Starter:` comment.

Visual changes: the header on phones shows the action button beside
Menu when the site sets one (none in the boilerplate's own header; the
stylebook's centred preview shows it); a statement hero with a second link
shows it.

Checked with `composer check` (59 unit tests, new ones for placed
patterns and the footer warning, PHPCS, PHPStan), the browser suite at desktop and phone width,
a page placing `blockstudio/starter-cta` rendered on a local WordPress
and passing the check, and the three header layouts screenshotted at
360px with no horizontal scroll.

## 0.8.1

The first site built on 0.8.0 (Crafted direction, always
dark) passed every check and looked like its own site. Building it, and an
outside review of the result, found five problems in the boilerplate and a
few gaps in the playbook. This release fixes them.

- **FAQ links open their question.** A link to a question
  (`#can-editors-change-pages`) now opens it, with or without JavaScript.
  Browsers open a closed `<details>` only when the fragment points inside
  its hidden content, so the id moved from `<details>` to the answer, with
  a scroll margin that keeps the question in view. The old test only
  passed because it linked to a question it had just opened by clicking;
  the new one loads a later question fresh, with and without JavaScript,
  and failed before the fix.
- **A dark-first scheme.** `composer design` offers `palette.scheme: dark`:
  the site is always dark on screen and in the block editor, has no
  switch, and prints in the light palette. Before, a dark site had to
  hand-set dark colours as its light palette, which then printed and was
  contrast-checked as "light". theme.json records the choice as
  `custom.scheme` (owned by the seed; `Starter\Tokens\scheme()`), and the
  check now fails a seed whose `roles.base` is dark unless its scheme is
  `dark`.
- **The columns footer lists each link once.** Its second group leaves out
  links the header group already has, and disappears when nothing is
  left; the sample menu puts every link in both.
- **`--answers` with a relative path works from a symlinked theme
  folder.** The path is read from the folder the command was typed in
  (the shell's own path, not the link's target), and a missing file is
  reported with the full path that was tried. `--help` now prints the
  whole description, including that the answers file is the input and
  design.json the output the check reads.
- **Crafted no longer reproduces the boilerplate's type sizes.** Its scale
  and base were the boilerplate's own (1.25, 1.0625), so a Crafted site
  differed in type only by its fonts. Now 1.3 and 1.125, and a unit test
  fails any direction that produces the boilerplate's sizes.
- **The card test clicks halfway down the card's edge**, not near a
  corner, which falls outside a large radius on Crafted's round shape.
- **Playbook**: dark sites use `scheme: dark`; every layout gets a reason,
  defaults included; name the custom block that carries the difference;
  content shown on two pages lives once; unsourced specific advice goes in
  the assumptions; a report gives passed, expected failures and failed
  separately, matches the files on link destinations, and a handed-over
  build carries its evidence.

Visual changes: the FAQ on the home page scrolls a linked answer into
view under its question; the columns footer (stylebook preview) shows one
group when the menus match. Nothing else a visitor sees changes.

Checked with `composer check` (theme rules, 57 unit tests, PHPCS,
PHPStan), the browser suite on a fresh WordPress 7.1.5 at desktop and
phone width, and the dark scheme by hand on that site: dark on screen and
in the editor's canvas, white when printed, no switch, a dark
`color-scheme` meta. The `--answers` fix was run from a symlinked folder
with `../answers.json`, directly and through composer.

## 0.8.0

Sites built from this theme by an agent came out as the theme in new
colours: same type, same hero, cards, FAQ and CTA in the same order, same
header and footer. This release adds a design step that lands a look of
each site's own before any page is written, the layouts to express it, and
a check that fails a site that is still the boilerplate. The boilerplate's
own pages change too (home page, stylebook); the visual changes are listed
at the end.

- **`design.json`**, the design seed: direction, palette, type, rhythm,
  shape, motif, voice, header and footer layouts, and the home page as a
  list of sections, each with a job. It owns a fixed list of theme.json
  paths (palette, dark palette, fonts, sizes, spacing, widths, radii,
  shadows, heading style, motif), the part layouts and the home page's
  order. The boilerplate ships a seed that describes its own demo.
- **`composer design`** (`scripts/design.php`): questions for a person;
  `--directions` (the five directions, three home arcs and the font
  library, for an agent to propose two to the owner); `--answers=FILE`;
  `--apply` (writes the owned tokens with contrast met in both schemes and
  a note for every colour it moved, copies fonts and licences, sets the
  header and footer layouts, scaffolds the home page and missing pages
  with `[write: ...]` markers while they are still the boilerplate's);
  `--adopt` (a seed for an existing site, changing nothing); `--prune`.
- **Directions** in `scripts/design/directions/`: editorial, crafted,
  bold, quiet, technical, each with type, scale, rhythm, shape, motif,
  layouts, home arc and a dark-palette tint. **Home arcs** (story,
  showcase, direct) in `arcs.json`, each with two sections the site must
  write itself. **Font library**: eight open-licence variable fonts in
  `scripts/design/fonts/`, each with its licence; only the chosen ones are
  copied into `assets/fonts/`.
- **Layouts**: `site-header` bar, centred, minimal (with an optional
  action button); `site-footer` compact, columns, statement; `hero` stack,
  split, cover, statement (eyebrow, image); `section` split with a rail,
  and the motif. New blocks: `media` (image and words, alternating),
  `steps`, `gallery`, `quote`, and the `placeholder` component, a designed
  empty image slot in the palette and motif (no stock photos). Headings
  read the display font and the seed's weight, case and tracking.
- **The check** (`scripts/check.php`): theme.json, the parts and the home
  page must match the seed; a site's seed puts at least two blocks of its
  own on the home page; a site must differ from the boilerplate's frozen
  fingerprint (`docs/baseline/boilerplate.json`) on at least two of
  palette, type and home composition; no `[write: ...]` may be left in
  `pages/`. `scripts/new-project.php` resets the seed, so a new project
  fails until the design step is taken.
- `Starter\Blocks\rows()` takes the required field as optional, for
  repeaters (the gallery) whose rows are all optional.
- The playbook starts with the design step: propose two directions, wait
  for the owner's pick, land it, build the site's own sections. "Prefer
  boring and the smallest site" is gone. The runbook says how to adopt a
  seed on an existing site and change the design later; lessons.md has
  why.

Visual changes: the home page is rebuilt on the Story arc (statement hero,
split section, media, steps with the motif, cards, FAQ, CTA); `/stylebook`
shows every header, footer, hero and section layout and the new blocks;
the footer and header are unchanged in layout (bar, compact).

Checked with `composer check` (theme rules, 53 unit tests, PHPCS, PHPStan
extreme-theme, no findings), the browser suite on a fresh WordPress 7.1.5
at desktop and phone width (85 passed, 1 skipped, now also checking every
stylebook layout), and a trial build in a copy: `new-project.php`, then a
restaurant on the Crafted direction and Showcase arc through
`--answers --apply`, two blocks of its own and copy, to a passing check;
its home page renders in its own type, palette, motif and layouts.

## 0.7.5

- The repository shows a Sponsor button that links to Buy Me a Coffee
  (`.github/FUNDING.yml`). Nothing on a site changes; the file is left out
  of the release zip with the rest of `.github/`.
- `scripts/new-project.php` removes `.github/FUNDING.yml`, so a project
  started from this theme doesn't carry the starter's sponsor link. Checked
  with `--dry-run` on a copy, which lists the file it would remove, and a
  real run on a copy, which removes it. `phpcs.xml.dist` lets `scripts/`
  call `unlink()`, as it already lets them write files: the VIP file rules
  are for code on VIP's servers, and these scripts only run from the
  command line.

## 0.7.4

Setting up the first real site from this theme, on a local WordPress, went
well but snagged at the edges. This release smooths those edges. Nothing a
visitor sees changes.

- `scripts/new-project.php` takes `--author`, `--author-uri` and `--repo`,
  and prints the theme header it wrote, marking each value it kept from
  the starter. Before, it kept the starter's Author and a GitHub owner
  without saying so. The Description is now on its list of things to do
  by hand.
- `scripts/post-deploy.sh` and `tests/fixtures.sh` read the WP-CLI command
  from `WP_CLI` (default `wp`), for local tools whose own `wp` is a wrapper.
- `IGNORE_HTTPS_ERRORS=1` lets the browser checks, login included, run
  against a local HTTPS site with an untrusted certificate.
- `composer lint` fails on warnings as well as errors, and a fresh project
  has none: the VIP file-write rules are off for `scripts/` (command-line
  tools whose job is writing the theme's files), and pattern titles are
  translated with `_x()` instead of the low-level function it calls.
- The README, AGENTS.md and the playbook now say: a symlinked theme works;
  pass `WP_PASS`, since local tools generate the password; run
  `theme.spec.js` on a throwaway install because its fixtures stay on the
  site, and only `demo.spec.js` on a site someone will see; edit theme.json
  values in place rather than re-serializing it; drop the starter's git
  history after a plain clone; and `brew upgrade node` when node can't load
  a library.

Checked: PHPCS (no errors, no warnings), PHPStan and the theme checks pass.
The full browser suite (83 passed, 1 skipped) passes on a WordPress whose
theme folder is a symlink to a copy outside it, with fixtures created
through `WP_CLI`, and again over HTTPS with a self-signed certificate and
`IGNORE_HTTPS_ERRORS=1`; without the setting the login fails on the
certificate. `new-project.php` was run on a fresh copy with and without
the new flags, and `scripts/check.php` passed afterwards.
## 0.7.3

A pass over every stylesheet WordPress prints on this theme's pages, looking
for more rules like the one that put a gap between template parts. Each
page template was rendered at desktop and phone width, light and dark, with
a page of core blocks an editor might stack, and the colour of each strip
of the page was sampled from top to bottom. Three kinds of problem showed
up; all three are fixed in `blockstudio/global/global-styles.css`.

- **Full-width core blocks meet edge to edge.** Groups, covers, columns and
  media & text set to full width stood a 16 px strip of page background
  apart, the same gap 0.7.2 removed between parts. A full-width block that
  follows another now has no top margin; the theme's own sections already
  sat flush.
- **A core group with a background has padding.** WordPress pads a paragraph
  or columns with a background but not a group, so text touched the edges of
  the colour. Such a group now gets `l` above and below and `m` at the
  sides, at zero specificity, so padding an editor sets still wins.
- **WordPress's light-mode colours follow the palette.** Striped table rows
  were `#f0f0f0` behind light text in the dark scheme (axe: colour contrast,
  serious). The stripes, the calendar's heading cells, the Search block with
  the button inside, the Navigation block's submenus and mobile overlay, and
  the image lightbox backdrop now use `surface`, `line`, `muted` and `base`.

Visual change: pages whose content stacks full-width core blocks, uses a
core group with a background, or a striped table (dark scheme). Pages built
from the theme's own blocks look the same.

`tests/fixtures.sh` gives the full-width landing page two coloured groups, a
cover, a striped table and a Search block, and a new browser check on it in
the dark scheme fails on a gap between full-width blocks and on axe. Without
the CSS it failed on both (16 px gaps; contrast on the striped rows); with
it the whole browser suite passes locally (85 passed, 1 skipped).

Left alone on purpose: on the default page template, `main`'s bottom
padding stands a final full-width band off the footer (the full-width
template has none), and a page on the full-width template starts right
under the header, as its content decides.

## 0.7.2

The header, the content and the footer now meet with no gap. WordPress
puts its default block gap (the `s` spacing step) above each top-level
part of a block theme, so a coloured section at the end of a page showed a
strip of page background before the footer, and the same strip sat under
the header. Pages whose bands and parts have different colours now read as
one surface. Visual change on every page: the strip above the footer and
below the header is gone; spacing inside sections, parts and post content
is unchanged.

- `blockstudio/global/global-styles.css` sets `margin-block: 0` on
  `.wp-site-blocks > *`, which beats WordPress's zero-specificity rule
  without touching the block gap anywhere else.
- Every page in `tests/theme.spec.js` and `tests/demo.spec.js` now fails if
  any top-level part has a block margin.

Checked with `scripts/check.php` and the browser checks in CI, which now
assert the zero margin on every template.

## 0.7.1

Less to carry into every new project. A review of what each check, script
and document had caught found that the ones that stopped real bugs were
Blockstudio PHPStan, the browser run (PHP errors, axe) and the theme rules
that came from production incidents. Those stay. The rest is gone or no
longer blocks a pull request. No change to how the site looks or works.

- The Lighthouse budget no longer runs in CI. It took a minute of every
  three-minute run and never failed one. `npm run lighthouse` still holds a
  site to `tests/lighthouse-budget.json`: run it before a launch and after
  adding a font, a library or large images.
- The wp-env local site is gone (`.wp-env.json`, `tests/wp-env-setup.sh`,
  the `env:*` scripts and the check that tied it to CI). It had not been run
  as designed, and any WordPress plus `tests/fixtures.sh` already works.
- No translation template ships, and CI no longer needs WP-CLI to check
  one (`scripts/pot.php`, `languages/blockstudio-theme.pot`). Every string
  stays translatable and translations in `languages/` still load; a project
  that needs another language runs `wp i18n make-pot` (AGENTS.md says how
  to add the pattern titles).
- `scripts/rename-field.php` is gone; no project had needed it. The runbook
  now says how to check whether a renamed field has stored values at all,
  and how to move them when it does.
- `scripts/check.php` drops two rules: store names (Blockstudio PHPStan
  already enforces them) and requiring `docs/playbook.md` to name every
  block and pattern.
- The Blockstudio contract (`composer agents`) is still the file agents
  read, but an out-of-date copy no longer fails `composer check` or CI.
- README.md is a quick start; AGENTS.md is the detailed guide. A new
  lesson says a check earns its place by catching something.
- Checked: `php scripts/check.php` passes; CI on this pull request runs the
  syntax, rules, unit tests, PHPCS, PHPStan and the browser checks.

## 0.7.0

Each kind of archive now has its own page. Authors, categories, tags and
dates had shared one archive template with a different heading, which
treated them all as "some posts". They are different visits, and the
difference shows most at the top of the page.

- **Author archives** (`templates/author`, `starter/author-intro`) show
  the person: their avatar, name, biography, how many posts they have, the
  month of their first post ("Writing here since"), and their website,
  linked with `rel="me"`. An author without a biography still gets a
  sentence that reads as a person.
- **Hierarchical term archives** (`templates/term-hierarchical`,
  `starter/category-intro`) cover categories and any taxonomy with
  parents. They show each parent, linked, above the name, and the terms
  inside this one below it. A term with no children lists the others
  under the same parent. Without a description, a line says how many
  posts the term holds.
- **Flat term archives** (`templates/term-flat`, `starter/tag-intro`)
  cover tags and any taxonomy without parents. They show the taxonomy's
  label, the description and the post count, and "Often with": the terms
  that appear most on the same posts, read from the newest 50.
- **Date archives** (`templates/date`, `starter/date-intro`) show the
  period in words. Year, month and day titles now all use a translatable
  date format; the day title used the site's default format before. Below
  the title are the nearest earlier and later periods that have posts
  (empty months and years are skipped) and the way up from a day to its
  month and from a month to its year. A year also lists its months that
  have posts.
- `inc/archives.php` adds `term-hierarchical` or `term-flat` after the
  term's own templates, based on whether its taxonomy is hierarchical. A
  custom taxonomy gets the right page with no template of its own, and a
  `category-{slug}` or `taxonomy-{tax}` template a site adds still wins.
  Every lookup there is one bounded query (`no_found_rows`, `fields` set
  to `ids`), kept in the object cache until a post or term changes.
- The post list under each archive is still the one `parts/post-list`.
  `archive` now serves post type archives and acts as the fallback.
  `starter/list-intro` keeps the blog, search, post type archives and 404.
- Visual change: author, category, tag and date archives (the list below
  is unchanged).
- Fixtures: a child category (Setup, under Guides), a second tag that
  shares a post with `examples`, an author website, and posts in March
  2025 and November 2024, so every new element has something to show.
- Checked: the browser checks now visit the year, month and day archives,
  a child category, the tag and the author, each with axe. New tests cover
  each introduction's own parts (77 passed, 1 skipped, desktop and phone).
  Also run: `composer check`, PHPCS, Blockstudio PHPStan, the contract,
  `pot.php --check` and Lighthouse.
## 0.6.2

Fixes from a second outside review, each checked against the code and
Blockstudio 7.7.15's source first.

- Blocks read their fields through helpers that tolerate a missing value
  (`Starter\Blocks\text()`, `rows()`). A repeater row written by hand in a
  page or pattern can leave a field out, and Blockstudio does not fill it
  from the default, so `features`, `cards` and `faq` warned on such a row.
  Unit tests for every helper in `inc/blocks.php` now feed them those shapes.
- Hero and call to action print no empty heading when the heading is
  cleared, as cards, features and FAQ already did.
- FAQ answers get ids that stay unique on the page: a repeated question gets
  `-2`, and one made only of punctuation gets `question`. The search field's
  id is unique per form, so two forms on a page keep their labels.
- `templates/index.html`, the fallback used only without Blockstudio, said
  "Nothing here yet." in English whatever the site's language; it now shows
  core's search form, which WordPress translates. `scripts/check.php` fails
  on words written in any template or part source.
- `inc/tailwind.php` reports (with WordPress's own notice, which CI's empty
  error log catches) if Blockstudio's Tailwind source ever stops starting
  with `@import "tailwindcss"`, instead of letting Preflight back in quietly.
- The staging reset no longer stops at 500 pages or customizations, and its
  before-and-after snapshot is an option deleted after the report, not a
  transient that could expire mid-reset. The field rename says "changed"
  (it counts a value dropped where the new name already had one) and the
  runbook says which post types get revisions.
- `scripts/check.php` also fails when an `inc/` file's `bootstrap()` is not
  called from `functions.php`, when a template has no entry in
  `tests/theme.spec.js` (front page and a plain page are now visited, from a
  new fixture page), and on PHP in any block folder without the ABSPATH
  guard; it reads either quote style in block names and store names.
- Two more contrast pairs are measured: links and the accent on the
  surface colour.
- Docs: field-reading helpers in AGENTS.md; what `composer check` does not
  cover (the .pot, browser checks, the budget); how the Lighthouse script
  samples; lessons for rows written in markup, the wp-env and CI match, and
  which contrast pairs are listed.
- Visual change: none on the sample pages; an empty hero or call-to-action
  heading no longer leaves a gap.
- Checked: `php scripts/check.php` passes, and fails on each new rule when
  broken on purpose; 26 unit tests pass; `php scripts/pot.php --check` is
  current.

## 0.6.1

Fixes from a full review of the code and the docs.

- The PHP tools in `scripts/` and `tests/` now do nothing when they are
  requested over the web. A host that deploys the repository serves them
  like any other file, so any visitor could run `scripts/tokens.php` (which
  rewrites `tailwind.css`) or make `scripts/check.php` walk the theme.
  `scripts/tokens.php` is also no longer in the release zip; the release
  job now fails if any development script is. `scripts/check.php` fails on
  a tool without a command-line or ABSPATH guard.
- The 404 page's heading and sentence, and the "Tagged:" label under a
  post, were written in template markup, which is compiled once and never
  translated. The 404 heading now comes from `starter/list-intro` and the
  tags from `starter/post-meta` (`context="tags"`), so both are in the
  `.pot` and follow the site's language. Same words as before; the tags
  line now matches the post details above it (small, muted).
- Docs now say what the code does: Tailwind's theme is generated from
  theme.json by `composer tokens`, not built on each compile; the browser
  job checks the dark scheme on the front page, not on every template; a
  project adds a line to `tests/theme.spec.js` per template it adds. Two
  new lessons explain the fixes above.
- Checked: `php scripts/check.php` passes and fails on an unguarded tool;
  `php scripts/pot.php --check` is current; a tool requested through
  PHP's built-in server prints nothing. New browser checks: the 404 heading,
  and the tags line on a tagged post and its absence on an untagged one.

## 0.6.0

Translations and printing.

- `languages/blockstudio-theme.pot`: the template translators start from,
  with every string in the theme's PHP, theme.json, block.json and the
  style.css header, plus the titles and descriptions of the patterns in
  `bs-patterns/`, which WP-CLI can't find on its own. `composer pot`
  writes it (it needs WP-CLI); CI fails when it is out of date. It leaves
  out the date, the year and the version, so it changes only when a string
  does.
- Translations in `languages/` now load (`Domain Path` in style.css and
  `load_theme_textdomain()`), and pattern titles and descriptions are
  translated in the inserter, with the contexts core uses for a theme's
  patterns. Blockstudio registers them in English.
- "Posts from %s" had one string for year, month and day archives, with
  three different translator comments. Many languages say those
  differently, so each now has its own context.
- Print styles: a printed page is its content in the light palette, even
  when the visitor chose dark, and inverted bands print as plain text.
  Navigation, the scheme switch, search, previous and next links, and the
  comment form are left out. Links in post content print their address,
  every FAQ answer prints whether it is open or not, and headings stay
  with what follows them.
- Checked: a French catalogue translated a pattern title and an archive
  title; two new browser checks (print on a post with comments, and the
  FAQ printed) pass, and fail with the print styles taken out.

## 0.5.0

What to do when a change meets content that already exists.

- `docs/runbook.md`: who owns each kind of content (files, editors, the
  database), and the steps for renaming a block field, renaming or removing
  a page, getting back a page a sync trashed, fixing a page that drifted
  from its file, resetting staging, and rolling back.
- `scripts/post-deploy.sh --reset`: makes a staging or local site match the
  files. It removes this theme's Site Editor customizations and saved global
  styles, makes every page rewrite from its files, syncs authoritatively and
  names the pages it put back. It refuses where the environment type is
  production, which is also what WordPress reports when none is set.
- Why the reset clears fingerprints: a sync skips any page whose files did
  not change, even with `--authoritative --full`, so a file page edited in
  the database kept the edit through every deploy.
- `scripts/rename-field.php` (WP-CLI): moves stored values when a block field
  is renamed, including inside repeater rows, in posts, editor-owned pages,
  synced patterns and Site Editor customizations. Dry run by default; each
  changed post gets a revision. Pages their files own are left to the sync.
- No visual change.
- CI now checks that the reset refuses on production, that a drifted page
  comes back from its file, and that the rename dry run runs on a fresh
  install.
- Checked on WordPress 7.1.5 with Blockstudio 7.7.15: the reset (including
  a removed Site Editor customization and a drifted page), the production
  refusal, renames at the top level and in repeater rows, a page slug
  change (same post, 301 from the old URL), and a removed page coming back
  from the trash; `composer check` and the browser tests.

## 0.4.0

The rest of WordPress's ordinary pages, and the blocks editors reach for.

- Attachment pages: a site that turns them on (WordPress turns them off on
  new installs) gets a template showing the image at a large size or a
  download link, the caption, description, file type, size and dimensions,
  and a link back to the post it was uploaded to (`starter/attachment`).
- "Full width, no title": a page template editors can pick for landing
  pages, so sections run edge to edge with no title above them. A page in
  `pages/` picks it with `"pageTemplate": "full-width"` in page.json; a page
  without the key keeps whatever an editor chose.
- The stylebook now shows the core blocks editors use (headings, lists,
  quote, pull quote, table, code, preformatted, separator, buttons,
  details, columns, a coloured group, search) under the tokens, so a block
  that looks wrong shows up in one place.
- Comments: avatar beside each comment, author and date on one line, a rule
  between comments and replies indented behind a rule of their own. Sizes
  and colours are theme.json block styles; the layout is in
  `blockstudio/global/global-styles.css`.
- Form fields WordPress prints (comment form, core Search block, password
  form) get the theme's field style. Their border, and the search form's,
  is now the muted colour: the old line colour was too faint for the 3:1
  that WCAG 1.4.11 asks of a field's edge.
- Visual change: single posts (comments), the search and 404 pages (field
  border), the stylebook, and any attachment page.
- `tests/fixtures.sh` adds a threaded reply, an image with attachment pages
  turned on, and a page on the full-width template; the browser tests visit
  the attachment and full-width pages, check the reply sits inside its
  parent, and log in to check the stylebook (axe included).
- Checked with `composer check` and the browser tests on WordPress 7.1.5
  (43 passed, empty PHP error log).

## 0.3.0

Every ordinary list and post page now says what it is.

- One list: the blog, archives and search share `parts/post-list` instead
  of three copies. Each item shows its title, date, author and excerpt.
- `starter/list-intro` gives each list its heading: a category or tag with
  its description, an author with avatar, name and biography (or a sentence
  that still reads as a person), a month or year in words, a post type
  archive, or "Results for …" with a count. There are still no category,
  tag, author or date templates: they would be copies with another heading.
- `starter/empty-state`: an empty blog or archive, a search with no results
  and the 404 page say so plainly and link home (and to the blog). The 404
  page has the search form; the search page keeps its own above the list.
- `starter/search-form`: one search form for the search page and the 404.
- Single posts: date, author (linked to their archive) and categories under
  the title (`starter/post-meta`), the author with their biography after the
  post, previous and next post (`starter/post-nav`), and comments that
  actually render: core/comments had no inner blocks, so it printed an
  empty box. Comment styling comes in the next release.
- The blog marks a sticky post "Pinned"; archives and search don't, since
  they don't lift it.
- Visual change: blog, archives, search, 404 and single posts.
- `tests/fixtures.sh` adds a category, a tag, an author biography, a dated
  and a sticky post in CI, and the browser tests now visit category, tag,
  author, month and empty-search pages and check their headings, the Pinned
  label, the author link, the post navigation and the comment thread.
- Checked with `composer check` and the browser tests on WordPress 7.1.5
  (35 passed, empty PHP error log).

## 0.2.0

What editors build first, and patterns to start them from.

- New blocks:
  - `starter/cards`: a grid of cards (2, 3 or 4 columns on wide screens),
    each with an optional image, a title, a sentence and a link that makes
    the whole card clickable. Images use `wp_get_attachment_image()`, so they
    get srcset, dimensions and lazy loading.
  - `starter/faq`: questions in native `<details>`. Works without
    JavaScript, and `#question-slug` in a URL opens that answer.
  - `starter/cta`: one centred ask with up to two links, for a contrast or
    primary band.
- Patterns: `bs-patterns/` holds a page opening, a card grid, an FAQ, a call to
  action band and a plain text section, in the theme's own inserter
  category. Core patterns stay off; until now the inserter offered nothing.
- `Starter\Blocks\link_value()` and `attachment_id()` read `link` and
  `files` fields the same way in every block; the hero uses the first.
- `scripts/check.php` covers `bs-patterns/`: blocks that exist, no PHP, a
  `pattern.json` whose name starts `starter-` and whose category is the
  theme's.
- Visual change: the home page gains a card grid, an FAQ and a call to action
  band in place of the closing text band.
- Docs: Site Editor colour changes don't reach utilities (README), the
  `color-mix()` browser floor (lessons), and why post-deploy syncs every
  time (post-deploy.sh). These close the last three review notes.
- Checked with `composer check` (PHPCS, Blockstudio PHPStan, contract) and
  the browser tests on WordPress 7.1.5, with new tests for the FAQ (with
  JavaScript off) and for clicking anywhere on a card. All five patterns
  register in the theme's category; a card with an image renders srcset and
  dimensions.

## 0.1.2

Fixes from an outside review of 0.1.1. Each finding was checked against
Blockstudio 7.7.15 on a live install first; only the ones that held up are
here.

- Every Tailwind class is now checked. Blockstudio's PHPStan reads utilities
  only where they are written in a markup `class` attribute, so the classes
  the header links and the section band kept in PHP strings went unchecked
  (a made-up class there passed). The header writes its classes in place,
  and `section` prints its tone and space as `data-tone`/`data-space` and
  styles them with `data-[...]:` variants. `Starter\Blocks\band()` now
  returns checked field values, not classes. No visual change.
- `inc/page-paths.php` is gone. Blockstudio 7.7.15 stores theme-relative page
  locations (`theme:pages/about`), so the filter that rebased absolute paths
  never matched anything.
- The Home and About pages no longer carry placeholder descriptions, which
  were copied into the excerpt and so into a search result's description.
  Add a real `description` to `page.json` when the copy is written. A site
  that already synced the placeholders keeps them as excerpts until they are
  cleared in the editor: a sync never empties an excerpt.
- `scripts/check.php` fails on a `custom.contrast` entry it cannot read; it
  used to be skipped without a word.
- The theme switch reads its localStorage key only from the server
  (`Starter\Color_Scheme\STORAGE_KEY`) instead of repeating it in
  `script.js`.
- The section's Extra classes field is a `classes` field with Tailwind
  autocomplete in the editor.
- CI's browser job installs WordPress 7.1.5 rather than whatever is newest,
  so a WordPress release can't change the result without a commit.
- Docs no longer claim every `inc/` file has a `bootstrap()`: helper files
  (`tokens`, `blocks`, `nav`) have none.
- Checked with `composer check` (PHPCS, Blockstudio PHPStan, the contract)
  and the browser tests on WordPress 7.1.5; a made-up class in the header
  and in `section` now fails PHPStan.

## 0.1.1

- The Light/Dark/System switch no longer shows to visitors without
  JavaScript, where it could do nothing. Its `inline-flex` utility beat the
  browser's `[hidden]` rule; `[hidden]` now always hides
  (`blockstudio/global/global-styles.css`).
- Checked with a new browser test that loads the front page with JavaScript
  off and expects the switch hidden; the existing tests still pass.

## 0.1.0

The first version of the boilerplate, built from what five production themes
learned. `docs/lessons.md` gives the reason for each decision.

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
