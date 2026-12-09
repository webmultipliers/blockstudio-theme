# Playbook: from a prompt to a site

For an agent (or a person) handed a short brief, such as "a farm-to-table
restaurant in Portland called Hearth & Vine", who has to turn this
boilerplate into that site. Read `AGENTS.md` first, `docs/methods.md`
before you write a block, and `docs/lessons.md` when a rule surprises you. When this file and the code disagree, the code
and `scripts/check.php` win: fix this file in the same pull request.

The boilerplate gives you rails: tokens, templates, checks, accessibility,
deploys. Its blocks are worked examples of the methods, not parts to
assemble a site from (in a new project they sit in `reference/`, outside
the running theme). A site that comes out as the boilerplate in new
colours has failed, however green its checks are.

## The rails

Never break these. `AGENTS.md` has each in full; they are listed here
because a site built without them fails late and expensively.

1. **Nothing about the look comes with the theme.** There is nothing to
   pick from: every colour, typeface, size and section is decided for the
   site in front of you, from its brief and its concept (step 3).
   `design.json` records what the site is about and how it is put
   together; the check holds the theme to it.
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
6. **Dark mode is a second palette** in `theme.json` (or none, for a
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
until step 4), moves the boilerplate's content blocks, its header and
footer and its patterns to `reference/` (see step 5), removes the sample
About page, and prints the theme header it wrote and what is left by hand.
Leave out `--author` or `--repo` and the boilerplate's values stay; the
summary says so. If the copy came from `git clone` rather than a template,
it still carries the boilerplate's history: `rm -rf .git && git init`
before the first commit.

`design.json` keeps the release the copy was made from (`origin`). Start
from the latest release: `composer design` prints the origin and, when a
newer release is out, says so. Rules that changed after the copy was made
still apply at the end, so read the changelog and bring them in before
sketching, not after.

### 3. Propose two designs, and wait

A design is a **concept** first: one organising idea, said in a
sentence, that decides at least three of what the first screen shows,
the order of the page, how the main action is treated and what the
imagery is. It need not be an object or a place. A page built on one
huge word, on a field of one colour, on the owner's photographs, on a
single number from the brief or on how the business's day runs has a
concept as much as one built on a thing from the trade; a concept that
turns the page into a paper document from the trade is the habit, and
it is used only when a first screen drawn that way wins on its merits
(below). From the concept come three to six **moves**, things a visitor
can see and point at, each with the place it shows and the block that
carries it. Type and colour serve the concept, not the other way round.

#### Draw first screens before you decide

Two proposals written by one agent in one sitting are one idea twice:
the same reading of the brief, the same habits, and everything this
repository says about tokens and blocks already in mind. So the first
screens are drawn before the concept is settled, by processes that know
none of it, and the proposals are written from what was drawn.

1. **Roll.** Write the site's brief (step 1) to a file and run
   `composer design -- --roll --brief=brief.md`. It makes a studio
   folder outside the theme with a folder per candidate (`t1` to `t4`),
   one for the control and one for the critic, and prints the next
   steps. Each candidate gets three numbers: where the headline sits on
   a three by three grid, how much of the first screen is solid colour,
   and how many times larger the largest type is than the smallest. They
   are pressure to leave the habitual page, not a look, and the folder's
   `PROMPT.md` says what a designer does when a number cannot be kept.
2. **Gather.** Never a website. No page is screenshotted for the
   designers, a competitor's least of all: nobody agreed to it, and a
   design that follows one page cannot be shown to be its own. What the
   designers look at comes from two places, in this order:
   - **The owner's own material**, asked for at the start: photographs
     of the place, the work, the tools, the raw materials and surfaces,
     the signs and the printed things (menus, invoices, packaging), and
     the street outside. They go in the studio's `owner/`, each described
     in `owner/owner.json` with who took it and how it is the owner's to
     give (`basis`: taken by the owner or an employee, or a licence or
     assignment from the photographer, with `document` naming the copy).
     A file with no basis is refused, and one showing people needs their
     releases or is cropped or blurred first (`redacted`).
   - **Objects from open collections**, to fill what the owner's material
     leaves out. Search a collection the tool reads (`met`, `artic`,
     `cleveland`) with words from the brief: its materials, objects,
     place, era and process. Choose from well down the results, not the
     first page, and from more than one collection. Each object goes in
     `refs.json` with its `source` and `object` id, the one `attribute`
     it gives (colour, type, density, composition, motif or texture), the
     `reason`, and the `query` and `rank` it was found at.

   `composer design -- --refs --studio=DIR` reads each object's own
   rights field and refuses anything that is not CC0, public domain or
   CC BY. It hands every designer the owner's files and a different two
   objects, so one object cannot become every candidate's image, gives
   the critic all of them, and records every input in the studio's
   `lineage.json`. It warns when one collection gives more than 40% of
   the board or more than half come from the first 20 results. Nothing it
   fetches ever ships in the site: an object is looked at, not used.
3. **Draw.** Each candidate folder is one designer: a separate process
   started in that folder, which reads its `PROMPT.md` and writes
   `thumb.html`. The tool prints the command when `DESIGN_AGENT` names
   one that runs without questions. A designer is given
   `docs/design/brief.md` and never `AGENTS.md`, this file or the
   theme: what it does not know it cannot repeat. Without such a
   command, write each thumbnail yourself, one folder at a time,
   reading only that folder; the run record says `prompt-only`, and the
   owner is told the designers were not blind. The control is drawn the
   same way with no roll and no references: the page anyone would make.
4. **Measure.** `npm run studio -- render DIR` screenshots every
   thumbnail at desktop and phone width, measures contrast, sideways
   scroll on a phone and whether the action is on the phone's first
   screen, and writes a contact sheet. A candidate that fails gets its
   `REFINE.md` and one more try from the same designer.
5. **Cut.** The critic is one more process, started in the critic
   folder, that sees only the pictures. It groups the candidates by
   layout and cuts any that could be swapped with the control or with
   another candidate without the business noticing. One that is
   different but weak it sends to `refine` with the change to make:
   that designer follows its `REFINE.md`, you render, and the critic
   looks once more. Two survivors that show the same kind of image are
   one idea about what the site shows; the critic says so, and a
   proposal grown from the second finds its own imagery before it is
   sent. Fewer than two left
   standing: `composer design -- --more --studio=DIR` rolls four more,
   once. Still fewer than two: stop and tell the owner what was tried.
6. **Pick two.** The two proposals grow from two surviving candidates
   in different layout groups, never from the control.
   `composer design -- --pick=tN --studio=DIR` records the run in
   `docs/design/studio.json`, and where its inputs came from in
   `docs/design/lineage.json`, for each one you take forward, and the
   proposal's `design.json` carries its roll. Send the owner the
   contact sheet with the proposals, cut candidates included.

A site of one page, or an owner who has already given the design, skips
the studio: say so with the proposals. What follows applies to a
proposal however it was reached, and it is where the rails come back:
a thumbnail is a picture of a first screen, and the proposal is that
picture made into something this theme can build.

A move can be an ornament (a sawn edge on a bar, a mark beside a
heading), but ornaments alone give the familiar page in new clothes:
full-width bands, each a centred column with its heading at the top
left. So at least one move is about **how the page is laid out**,
taken from the concept: what crosses the column, where the image sits
against the words, what the grid is, how one section meets the next
("the prices run down the left edge of every section"; "each section
starts on a full screen of one colour"; "the headline runs off the
right edge and the next section finishes it"). The sketch draws it, and
the build keeps it at phone width.

The concept does not stop at the home page. At least one move is on an
inner page, carried by a block that page has of its own, which does
there what the concept does on the home page. A
home section placed again does not count, and neither do the title and
text column every inner page stands in: without such a move, every
inner page comes out as a title, a column of prose and a home block
repeated.

The opening is where the concept is seen first, so the headline and
whatever carries the concept share the first screen, at desktop and at
phone width. A headline on an empty ground with the image in a strip
below it has put the concept second. On a phone that usually means a
shorter lede, the image behind or beside the headline, or the image
first; check the phone screenshot of the sketch, not only the desktop
one.

How the opening is arranged is a decision too. The habit is a headline at
the top left, a paragraph, a button beside an underlined link, and the
art to the right or below: the familiar page again, whatever the art.
Take the arrangement from the concept and from the thumbnail the
proposal grew from, and do not give both proposals the same one. The header already carries the
main action on a phone, so the opening does not repeat it there as the
next thing on the screen.

The two proposals are two decisions, not one page in two skins. Both use
the same real headline, the same main action and the same piece of
evidence from the brief, so what differs is the design. The home page's
sections are part of that design: which questions it answers, in what
order and how many come from each concept, so two proposals with the same
outline in the same order have made one decision twice. For each, say in
one sentence what a visitor sees first, what they learn from it, and why
that makes the next step easier. If the difference could not be described
with the name and the colours hidden, redo one before sending either.

A home page is as long as what the brief can support. For each section
you propose, name the visitor's question and the fact, object or
instruction from the owner that answers it. Two sections resting on the
same evidence are one section; a section with none is left out, or the
material is asked for. No outline is supplied: the sections, their order
and their number come from this business, and a home page need not walk
a visitor down to one request. The same goes for imagery: say what each
image is for, and check it is a kind the site can carry (methods,
section 9). A drawing is one the method can draw ("What can be drawn");
a concept whose object can only be shown as a
likeness (the instrument, the dish, the building) shows it as a slot
for the owner's photograph, designed and captioned, with diagrams and
marks around it; a sketch that draws the likeness is redone before it
is sent.

Write **two** proposals for the owner, each with:

- the concept, what stands in for photographs, and what it avoids;
- the moves, and the header: what it is for this site and why;
- its tokens (below), and where each choice came from;
- the home page as jobs, with the block you would write for each;
- a **sketch**: `composer design -- --answers=a.json --sketch=a` writes
  `docs/design/a.css` (this proposal's tokens and fonts; it says what is
  missing or below its contrast floor) and
  `docs/design/a.html`, which starts with short names for the tokens, a
  reset and the concept's moves as comments. Draw the header, the opening
  and one home section in it as plain HTML, with the art, and below them
  the top of the inner page a move is on; every move in the header, on
  the home page or on that page is drawn, so the owner judges what
  the concept says and not a description of it. It changes nothing else,
  so two sketches sit side by side. Send the owner screenshots of both,
  taken at the same two widths (desktop and phone).

#### Decide the tokens

Each proposal carries its own `tokens`: the design's values, in
theme.json's own shape (`settings` and `styles`), laid over theme.json
when the proposal is applied. The boilerplate's theme.json shows the
shape and the names; its values are the demo's, and a site keeps none of
them by default. Decide each from the concept and the brief. Ask what
the concept needs of each: which colour has to cover a whole screen and
still hold text, how large the largest line has to go, how tightly the
page is set. A proposal grown from a thumbnail starts from the colours,
families and sizes that thumbnail used, corrected until the pairs pass.

- **Colour** (`settings.color.palette`): nine roles, a `#hex` each.
  `base` is the page and `surface` a quiet band on it; `contrast` is the
  text and `muted` the secondary text; `line` is rules and borders;
  `primary` is links and the main button, with `on-primary` for words on
  it; `accent` is the second colour, with `on-accent` for words on it.
  Start from what the business already has (a sign, a product, a
  material, a logo) and from the concept, not from a favourite.
  `settings.custom.dark` holds the same nine for the dark palette and
  `settings.custom.scheme` says how the two are used: `light-dark` (light,
  with a switch), `light` (set `custom.dark` to `null`) or `dark` (always
  dark on screen and in the editor; the light palette is what prints).
  The pairs in `settings.custom.contrast` are measured: when one fails,
  change a colour, never the floor. Seven are always required (text and
  secondary text on the page and on the quiet band, the words on
  `primary` and on `accent`, and `primary` on the page at 3:1 for the
  focus ring). `primary` and `accent` must also pass as text on `base`
  and `surface` once they are set as a text colour: links are `primary`
  until the proposal's `styles` say otherwise, so a `primary` meant only
  as a bright ground sets links in another role.
- **Type** (`settings.typography.fontFamilies`): three families, `sans`
  (running text), `display` (headings) and `mono` (code: theme.json sets
  `<code>` and `<pre>` in it). Choose the typefaces this business would be
  set in. `mono` is not a label face: small labels, dates and figures are
  set in the site's own families unless the concept is about something
  typed or stamped, and a system stack is enough for code. A monospaced label in
  spaced capitals on every site is the same detail on every site. Any font under an open licence will do:
  put its `.woff2` (a variable file and the Latin subset, where they
  exist) in `assets/fonts/` with its licence file beside it, and name it
  in the family's `fontFace` (`"src": ["file:./assets/fonts/<file>"]`). A
  system stack needs no file. `composer design -- --prune` deletes font
  files theme.json no longer names. The Lighthouse budget
  (`tests/lighthouse-budget.json`) allows three font files, 100 KB
  together: one variable file per family, or an italic in place of one
  family's file with that family on a system stack.
- **Sizes** (`settings.typography.fontSizes`): six, `small`, `medium`,
  `large`, `x-large`, `xx-large`, `huge`. Each has a `size`; the larger
  ones a `fluid` `min` and `max` so they shrink on a phone. How far
  `huge` is from `medium` is a decision: a poster and a ledger differ
  here more than anywhere.
- **Space** (`settings.spacing.spacingSizes`): six steps, `xs` to `xxl`,
  and the two widths in `settings.layout` (`contentSize`, `wideSize`).
- **Shape**: `settings.custom.radius` (`sm`, `md`, `lg`, `full`; `0` is
  a value), `settings.shadow.presets` (`sm`, `md`; `none` is a value) and
  `settings.custom.heading` (weight, case, tracking, line height).
- **Styles**: `styles.elements.button` is every button and button-looking
  link on the site, `styles.typography.lineHeight` the running text.
  Change anything else in `styles` the concept needs (links, captions,
  quotes, separators).

The tool checks only that each name has a value and that the contrast
pairs pass. Whether the values are right for this business is your
judgement and the owner's.

Then **wait for the owner's pick.** Never choose for them, even when one
looks obvious. If they reject both, ask what they disliked and propose two
more. If both are weak in your own judgement, say so and redo them before
sending either.

### 4. Land the design

Write an answers file with what the owner chose, then apply it:

```json
{
	"site": { "name": "Hearth & Vine", "business": "A farm-to-table restaurant in Portland.", "action": { "label": "Book a table", "url": "/visit/" }, "contact": { "method": "phone", "value": "503 555 0142" } },
	"concept": {
		"idea": "<the design's one organising idea, in a sentence>",
		"stands_in": "<what the imagery is, and what is owed by the owner>",
		"avoids": "<what this site must not look like>",
		"moves": [
			{ "what": "<a thing a visitor can see and point at>", "where": "home#open", "block": "<the block that carries it>" },
			{ "what": "<one about how the page is laid out>", "where": "header", "block": "<the header block>" },
			{ "what": "<one on an inner page>", "where": "menu", "block": "<a block that page has of its own>" }
		]
	},
	"voice": "<how the site speaks, in a sentence>",
	"tokens": {
		"settings": {
			"color": { "palette": [ { "slug": "base", "name": "Base", "color": "#<hex>" }, "... the other eight roles" ] },
			"custom": { "dark": null, "scheme": "light", "radius": { "sm": "<size>", "md": "<size>", "lg": "<size>", "full": "9999px" } },
			"typography": { "fontFamilies": [ "... sans, display, mono" ], "fontSizes": [ "... six sizes" ] }
		},
		"styles": { "elements": { "button": { "border": { "radius": "<size>" } } } }
	},
	"header": { "block": "<the header block>", "action": true },
	"footer": { "block": "<the footer block>" },
	"inner": { "title": "<the block for a page's title>", "body": "<the block for its column of words>" },
	"reuse": { "faq": "<why this reference block is right unchanged>" },
	"home": {
		"entries": [
			{ "id": "open", "block": "<block>", "job": "<what this section does for a visitor>" },
			{ "id": "<id>", "block": "<block>", "job": "<...>" },
			{ "id": "questions", "block": "faq", "job": "<...>" }
		]
	},
	"pages": [
		{ "slug": "menu", "title": "Menu", "purpose": "<what the page is for>" },
		{ "slug": "visit", "title": "Visit", "purpose": "<...>", "plain": "<why a title and a column are enough here>" }
	]
}
```

```sh
composer design -- --answers=answers.json --apply
```

The rules the check holds a designed site to (`status: "set"`):

- **A concept with three to six moves**, each naming a block of this
  site's and where it shows (`header`, `footer`, `home#<entry id>` or a
  page slug). The block must be placed there. One of them is on an inner
  page, in a block that is neither a home section nor the inner frame.
- **The header and the home page's opening are always the site's own.**
  `header.block` and the first home entry never name a reference block.
- **Other home sections are the site's own by default.** A reference
  block used unchanged is named in `reuse` with the reason, and at most a
  third of the home sections may be reused ones. A site section wrapped
  in the boilerplate's band counts as a band, not as the site's.
- **A job is not the boilerplate's.** A home entry whose `job` is the
  sentence `scripts/design/reference.json` gives for a reference block is
  that block with a new name.
- **Every other page** has a section from a block of this site's (one
  written for it, or one shared from the home page with `shares` and the
  reason), or is `plain` with the reason. The two blocks that frame every
  inner page (`inner.title`, `inner.body`; `docs/methods.md`, section 7)
  are not such a section.

Two things the seed carries that no check can supply:

- **`site.contact`**: how people reach the business (`method`: `email`,
  `phone`, `form`, `address` or `none`; `value`: the address, the number,
  or the page the form is on). The page the main action leads to needs
  it. If the brief does not say, ask (see "When to ask"); the seed cannot
  be applied without it, and `none` is an answer the owner gives.
  `--apply` writes it to `site.json`, which the release zip carries; a
  block that shows it prints it with `\Starter\Site\contact()` (the
  method, the value and a ready `href`), and the check fails a block or
  part that types the value itself.
- **`site.name`** becomes the site's title on deploy: `--apply` writes it
  to `scripts/deploy.json`, which `scripts/post-deploy.sh` reads (the
  release zip carries that file and not `design.json`). Spell it the way
  the header should.

The answers file is the input. Everything in it but `tokens` becomes
`design.json`, which is all the check reads; re-running `--answers`
rebuilds it. The tokens are laid over `theme.json` (a list, such as the
palette, replaces the whole list; `null` removes a key), and from then on
a value is changed in `theme.json`, followed by `composer tokens`.
Nothing is filled in for a site: a proposal without tokens, with a name
missing, or with a pair below its contrast floor is refused whole, and
nothing is written. A relative path is read from the folder you typed
the command in.

`--apply`:

- with `--answers`, writes the proposal's tokens to `theme.json`; always
  regenerates `tailwind.css`;
- moves each `reuse` block back from `reference/` to `blockstudio/`, with
  the component it renders;
- points `parts/header` and `parts/footer` at the seed's blocks;
- writes a stub in `blockstudio/` for every block the seed names that
  does not exist yet. A stub holds a `[design: ...]` line with the block's
  job, and the check fails while one is left. The two that frame the
  inner pages (`page-title` and `page-body` unless the answers name
  them) already work as stubs;
- scaffolds `pages/home/index.php` from `home.entries`, once, in a new
  project whose home page is still exactly the file
  `scripts/new-project.php` left; a home page anyone has edited is kept,
  and the check then says where it and the seed disagree. It creates
  missing pages inside the title and text column blocks, with
  `[write: ...]` markers where copy goes. It never rewrites a page after
  that; to change the story later, edit the page and the seed together;
- lists the site's blocks on `pages/stylebook`, under the tokens, once
  (not the home page's opening, which carries that page's `<h1>`).

Read what it prints: the list of what is left.
Commit `design.json`, `theme.json`, `tailwind.css` and the fonts together.

An existing project is not touched by any of this; `docs/runbook.md`
says how it gets a seed and keeps the rules it was built under.

### 5. Design the site's blocks

Every block the seed names is one you design: `blockstudio/<name>/`, one
job, drawn from the concept. Replace each stub.

**Read `docs/methods.md` first.** It is the nine methods a block is made
by here (one job, fields with defaults, classes written out and variants
by data attribute, every value a token, no JavaScript needed, the header's
landmarks, full width, content once, drawn art), each shown in a
reference block with a screenshot.

`reference/blockstudio/` holds the boilerplate's blocks (`hero`,
`section`, `features`, `cards`, `media`, `steps`, `gallery`, `quote`,
`faq`, `cta`, `site-header`, `site-footer`, `placeholder`) and
`reference/bs-patterns/` its patterns. WordPress and Blockstudio do not
load that folder. They show **how**; what a block looks like, how it is
laid out and what it is called come from the site's concept.

Work in this order, because the first three decide whether the site is
its own:

1. **The header** (`header.block`). Methods, section 6, lists what the
   browser tests hold any header to.
2. **The home page's opening.** The move a visitor sees first.
3. **The other blocks the moves name**, the inner page's one included,
   then the rest of `home.entries`,
   then the footer, then the inner pages' title and text column
   (methods, section 7).
4. Look at the home page beside the sketch the owner picked, at desktop
   and phone width. Where they differ, the page is wrong or the owner
   hears why. Then look at it with the words blurred: if every section
   is the same band (a full-width ground, a centred column, a heading at
   its top left) the layout move has been lost.

Do not copy a reference block and rename it: the check compares markup
(the same elements in the same order with the same classes fails). To
use one exactly as it is, name it in `reuse` with the reason and apply
again. Do not wrap the site's sections in the reference `section` band:
the check counts a wrapped section as the band.

**Imagery.** A site's imagery is whatever its concept calls for: a
field of colour, type, the owner's photographs, a pattern, a drawing,
or none. Methods, section 9, has the rule for each. What stands in until the owner's photographs arrive is drawn
for this site, from `concept.stands_in`, where the method can draw it,
and is a designed slot for the photograph where it cannot. The same
section says how it is made, what can be drawn and the bar it has to
meet. No check measures that bar: whether
art is good is a judgement the owner makes at the sketch and again at
the finished page, and the pull request shows the art in light and dark.
Run `npm run lighthouse` with the art in place.

Content shown on more than one page (a product range on the home page
and on its own page) lives once (methods, section 8).

Blocks the templates already place, so a page never needs them:
`brand`, `theme-toggle`, `list-intro`, `author-intro`, `category-intro`,
`tag-intro`, `date-intro`, `post-meta`, `post-nav`, `empty-state`,
`search-form`, `attachment`, `stylebook`.

After adding blocks or pages: `composer agents`, and commit
`docs/blockstudio-contract.md`. Add any block written since `--apply` to
`pages/stylebook/index.php`, so the owner sees each one beside the
tokens.

### 6. Pages and navigation

- `pages/home` is the front page and `pages/blog` the posts page; keep
  those names. Delete `blog` only if the site has no posts, and say so.
- Keep `pages/stylebook` (private; it is how the owner checks the design).
- Inner pages carry the concept too, by the rule in step 4. The owner
  judges them as well as the home page.
- Links go in `inc/nav.php` (`primary` for the header, `footer`).

### 7. Write the copy

In the seed's `voice`, everywhere: short paragraphs, concrete words, the
business name spelled the same way. Specific advice the brief did not give
(care instructions, timings, measurements) goes in the seed's
`assumptions` for the owner to confirm, like prices and hours. Replace every `[write: ...]` (the
check fails while one is left). Each home section does the `job` the seed
gives it.

Words that belong to one page are written in that page, as the block's
attributes or inner content, so `pages/` holds the site's words and an
editor finds them there. A block's field defaults are for content shown
on more than one page (methods, section 8), and otherwise only for a
short sample in the stylebook: a page made of bare block tags whose
words all live in `block.json` hides its copy from the check and from
whoever edits it next.

**Images.** List the photographs the owner owes in `imagery.owed` in the
seed, each with what it should show, so the pull request can name them.
Until they arrive, the site's drawn art or a slot designed for the
photograph stands in (step 5).

### 8. Check, fix, repeat

```sh
composer check                     # theme rules (incl. the seed), unit tests, PHPCS, PHPStan
bash scripts/post-deploy.sh --path=/path/to/wordpress   # pages synced
SITE_URL=http://localhost:8080 WP_PASS=... npx playwright test tests/demo.spec.js
SITE_URL=http://localhost:8080 npm run lighthouse       # before launch, and after adding images
```

`README.md` (Checks) has the options these commands take, and why
`tests/theme.spec.js` and its fixtures run in CI or on a throwaway
install, never on a site you will show anyone. Replace `tests/demo.spec.js` with one `checkPage()`
per page the site ships, and one test of the site's main task as a
visitor does it: from the home page at phone width, follow the main
action, and assert that the page it leads to says what to do and shows
the approved way to get in touch (the `mailto:`, `tel:` or form from
`site.contact`). A site whose point is reading tests finding the piece
instead; keep `tests/theme.spec.js` (a template you add
gets one line in its list).

When the check fails on the design, the message names the cause and the
file. The fix is always in the seed or the page, never in the check:

| The check says | Cause | Fix |
| --- | --- | --- |
| `settings.x has no ...` | theme.json lacks a name the blocks read | Give it a value of this site's in `theme.json`, then `composer tokens` |
| `parts/header does not place header.block` | a part was edited away from the seed | Change `header`/`footer` in the seed, apply |
| `sections are [...] but design.json home.entries are [...]` | the home page and its recorded story disagree | Make the page tell the seed's story, or change the entries |
| `the home page opens with "x", which is not a block written for this site` | the opening is a reference block or a core block | Design the opening (step 5) |
| `N of M home sections are not this site's own` | more than a third reused, or wrapped in the boilerplate's band | Design them for this site |
| `is the boilerplate's block, used unchanged, with no reason` | a reference block in `blockstudio/` the seed does not name | Add it to `reuse` with the reason, or write the site's own |
| `concept.moves[N] is at ..., carried by "x", but ...` | a move with nothing behind it | Place the block there, or change the move |
| `concept.moves has none on an inner page` | the concept stops at the home page | Give one move a page slug and a block of that page's own, and sketch it |
| `types the site's contact` | the address copied into a block's default | Print it with `\Starter\Site\contact()` |
| `has the job of the boilerplate's x, word for word` | a reference block under a new name | Say what a visitor comes away with, and design for it |
| `pages/x has no section from a block of this site's` | an inner page made only of prose | Design or share a section, or mark the page `plain` with the reason |
| `pages/x places y, also on the home page` | a shared section with no reason | Give the page `shares` with the reason |
| `is still the stub from composer design` | a block not designed yet | Design it (step 5) |
| `has the markup of the boilerplate's x` | a reference block copied and renamed | Design the block from the concept, or reuse `x` as it is with a reason |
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

It is a floor, not the goal, and it measures tokens and block names, not
how a page is composed. Two sites must read as two businesses: that is
what the concept, the site's own header and opening, and the owner's
look at the sketches are for.

### 9. Done

- `composer check` passes with no findings (no errors and no warnings).
- The browser tests pass at desktop and phone width.
- Every page from the brief exists in `pages/` and, where it should, in
  `inc/nav.php`.
- `composer design -- --credits` has written `pages/credits` (the fonts,
  and every entry `docs/design/lineage.json` marks `ships` with its
  `credit`: an owner's photograph says who took it), and the footer
  links to it.
- A person who has not read the seed can finish the site's main task
  from the home page on a phone. A main action that leads nowhere useful
  is not done, whatever the checks say.
- The busiest inner page, or the page the main action leads to, has been
  looked at beside the sketch at a narrow phone width with the longest
  real heading: no clipped text, no sideways scroll, no control out of
  reach. Whether the hierarchy and the art still work is the owner's
  call.
- The home page tells the story in `design.json` in blocks of the site's
  own, every move in the concept can be pointed at on the page it names,
  and the inner pages carry the same concept.
- The pull request has: the proposal the owner picked and why, with both
  sketches; each reused block and its reason; where each token's value
  came from; what was hard (the moves that were difficult to build, and
  anything the boilerplate made the build work around, so it can be fixed
  there); screenshots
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
  and the page, and what you did instead. Without that, nobody can reproduce it.
- A test in `tests/demo.spec.js` that works around the boilerplate's
  behaviour rather than checking the site carries a comment starting
  `// Boilerplate:` that says what it works around and the version, so it
  changes when the boilerplate does.

## When to ask

The design is always the owner's pick (step 3). Beyond that, ask only
where a wrong guess is expensive to undo:

- the kind of business or the site's main goal is unclear;
- brand colours or light-only versus dark matter to them and aren't given;
- a page they clearly need can't be inferred;
- how people get in touch is not in the brief (`site.contact`, step 4):
  an invented one is worse than none;
- the brief asks for something the theme leaves to plugins (forms, shop,
  booking engine, SEO, analytics, consent).

Otherwise choose a reasonable option, name it in your list of assumptions,
and carry on.
