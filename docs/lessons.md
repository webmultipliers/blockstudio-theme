# Lessons from five Blockstudio themes

This boilerplate is what five production themes taught us. Each lesson says
what went wrong or what worked, and what this theme does about it. When a lesson is enforced by a check, the check names it.

Read this before changing anything that a lesson touches. If you learn a new
one, add it here in the same shape.

## Blocks

**A `block.json` without a `"blockstudio"` object renders nothing.**
Blockstudio registers it as a static block with no template. On one site
this silently removed the author box, tags and comments from every post.
*Here:* every block has `"blockstudio": {...}`, even if only
`{"attributes": []}`. `scripts/check.php` fails without it.

**An "empty" `init.php` is load-bearing.** Blockstudio enqueues a folder's
`global-*` assets only if the folder has an `init*.php`. Deleting two blank
files on one site dropped the main stylesheet and the menu script from
every page. *Here:* `blockstudio/global/init.php` says why it exists, and the
check fails when a folder with global assets has none.

**Components render only through PHP.** A block with `"component": true` is
never registered with WordPress, so a page synced from files, or a template
compiled to block comments, prints nothing where it stands.
*Here:* `starter/brand` and `starter/theme-toggle` are components rendered by
`bs_render_block()`; the check fails if a template, part or page places one.

**Block names must not prefix each other.** The `bs:` tag parser pairs a tag
with the first matching close tag, so `</bs:x-section>` closed a
`<bs:x-section-rule>` and swallowed the rest of the page (another site named
its rule `divider` for the same reason). *Here:* the check
fails when one name is another's name plus a dash.

**Undeclared tag attributes are dropped.** `<bs:x-card class="wide">` stores
`class` and never renders it, because the block does not declare it. *Here:*
`starter/section` declares a `classes` text field; Blockstudio PHPStan reports
undeclared attributes.

**Template, part and page sources are markup, not PHP.** Their `index.php` is
parsed once and never executed; `<?php echo ... ?>` compiles to nothing.
Anything that depends on the request belongs in a block. *Here:* the check
fails on `<?php` in those files; block `index.php` files are the executed ones
and open with `defined( 'ABSPATH' ) || exit;`.

**A row written in markup can leave a field out.** The editor saves every
field of a repeater row; a page or pattern written by hand saves only what
it names, and Blockstudio does not fill the rest from the defaults, so
`$row['title']` warns. *Here:* block templates read fields through
`Starter\Blocks\text()`, `rows()`, `link_value()` and `attachment_id()`,
which take the fields and the key, and `tests/php/BlocksTest.php` feeds
them the shapes markup produces.

**InnerBlocks content arrives unrendered.** On the front end a site template
child is still block comments, so `strip_tags( $innerBlocks )` to test for
emptiness is always wrong. Render `<InnerBlocks />` and put
spacing on the children.

**Blockstudio rewrites only static `import ... from "npm:..."`.** A dynamic
`import()` of a package stays a bare specifier and throws.

**Never add `/** @var array<string, mixed> $a */` to a block template.** It
replaces the field shape Blockstudio PHPStan infers from `block.json` with an
open array, and every field check goes quiet.

## Templates and the block theme flag

**`templates/index.html` decides whether this is a block theme.**
`wp_is_block_theme()` looks for that file before Blockstudio registers
anything. A theme whose every template is a Blockstudio folder is treated as
classic and none of its templates are used (this happened twice). One site
took the other road, a hybrid theme with `block-templates` support and
no root `index.html`, because it was migrating a classic theme one page type
at a time. *Here:* one native `templates/index.html` (core blocks only, so it
also works if Blockstudio is missing); every other template is a Blockstudio
folder. The check fails without it.

**A Site Editor customization wins over the file until it is reset.** If a
template change does not show, look for a saved customization first. Keep the Create Block Theme plugin off: anything it writes into the
theme folder is lost on the next deploy.

**Bands need a full-width content area.** A block with `alignfull` inside a
post content area that is itself held to the content width cannot bleed.
*Here:* every template's `core/post-content` is `align="full"` with a
constrained layout, and `useRootPaddingAwareAlignments` is on.

**One list, many introductions.** The blog, archive and search templates each
carried their own copy of the post list, so a change had to be made three
times. *Here:* `parts/post-list` is the list, placed by every list template.

**Each kind of archive is its own visit.** An author, a category, a tag and
a date are different questions, and the difference shows most at the top of
the page, in the description area: one archive template with a different
heading treated them all as "some posts". An author is a person (avatar,
biography, website, how long and how much they have written); a term with
parents is a place in a tree (the way up, the terms inside it or beside
it); a term without parents is a thread through the posts (the terms that
appear beside it); a date is a point in time (the way up from day to month
to year, the nearest periods with posts). *Here:* `author`, `date`,
`term-hierarchical` and `term-flat` templates, each with its own
introduction block; `inc/archives.php` routes terms by whether their
taxonomy is hierarchical, so a custom taxonomy needs no template.
`starter/list-intro` keeps the blog, search, post type archives and 404.

**Pages that know what they are.** An empty archive, a search with no
results and a 404 each say so in words and offer a way on
(`starter/empty-state`); a single post names its author, links its
neighbours and its comments render. A sticky post says "Pinned" on the blog
instead of only sorting first. Attachment pages, where a site turns them
on, show the file, its details and the post it belongs to.

**Page shape is a template.** Landing pages want no title and
edge-to-edge sections; reading pages want a title in the column. The
`full-width` page template covers the first, picked in the editor or by
`pageTemplate` in page.json, and stored where WordPress keeps page
templates (`_wp_page_template`).

**Words in a template are never translated.** A template, part or pattern
source is compiled once into block markup, so a heading written there, or a
core block's `prefix="Tagged: "`, stays English on a site in any other
language, and no `.pot` can reach it. *Here:* text a visitor reads comes
from blocks through `__()`: `starter/list-intro` says "Page not found" on
the 404 page, and `starter/post-meta` (`context="tags"`) labels the tags
under a post.

## Tokens and CSS

**One token source.** Three themes kept colours in `tailwind.css` and mirrored
them in `theme.json`, then needed a drift check (a `check-tokens.php`
script, a stylebook) or a rule that a literal lives in exactly three places.
The other two pointed Tailwind at WordPress's preset variables instead, and the drift disappeared.
*Here:* `theme.json` is the only place a value lives. `composer tokens`
writes `@theme` from it to `tailwind.css`, so `bg-primary` is
`var(--wp--preset--color--primary)`. The file is generated, not edited, and
the check fails when it drifts from theme.json or when a colour literal
appears anywhere else.

**Static analysis can only check utilities it can see.** Building `@theme`
in PHP on every request (the first version of this theme) left Blockstudio's
PHPStan blind: it reported every token utility as unknown, 40 of them. A
theme with a committed `tailwind.css` did not have the problem. *Here:* the
generated file gives the analyser the real theme, and the request never
parses theme.json to compile CSS.

**WordPress rewrites some slugs.** Preset custom properties take the slug
through `_wp_to_kebab_case()`, so a spacing step `2xl` is printed as
`--wp--preset--spacing--2-xl` while the utility points at `--2xl`, which does
not exist: the padding silently vanished. *Here:* the step is `xxl`, and the
check fails on any slug that would change.

**Blockstudio's asset reset removes WordPress's global styles.** With
`assets.reset.enabled`, `var(--wp--preset--*)` resolves to nothing on the
front end. *Here:* the reset is off, so presets exist
everywhere and core blocks keep their styles.

**Layered utilities lose to WordPress.** WordPress prints theme.json and core
block styles unlayered, and unlayered CSS beats every cascade layer, so a
layered `text-primary` could not beat `a { color }` (three sites hit it;
one wrote down "link buttons need `!`"). *Here:* utilities are
imported unlayered and Preflight is left out (it also stripped bullets and
heading sizes from post content). Higher-specificity selectors still need `!`.

**Prefix utilities when content is not yours.** Every class in the final HTML
is a Tailwind candidate. On a site with years of Bootstrap-era post content,
`container`, `row` and `hidden` would match. One site used a `tw:` prefix.
*Here:* `PREFIX` in `inc/tailwind.php`, empty by default;
decide at the start of a project.

**Name tokens so utilities are unambiguous.** A colour and a font size both
called `base` make `text-base` mean two things. *Here:* the body size is
`medium`, and the check fails when a colour slug equals a size or shadow slug.

**Breakpoints are literals.** Media queries cannot read custom properties, so
breakpoints are copied as values. *Here:* `custom.breakpoint` in theme.json,
in rem, feeds Tailwind's `--breakpoint-*`.

**SCSS: `@import`, never `@use`.** Blockstudio's scssphp throws on `@use` and
`@forward`, Blockstudio catches it, and the stylesheet comes out empty. *Here:* blocks use plain CSS (native nesting works); the check
fails on `@use` in any `.scss`.

**Dark mode is a second palette, not a second set of classes.** Two sites
overrode tokens under `[data-theme=dark]` and applied the
saved choice with a tiny script before first paint, keeping it in
localStorage so cached pages stay identical for everyone. *Here:*
`custom.dark` in theme.json; `inc/color-scheme.php` repoints the preset
variables, so theme.json styles, core blocks and utilities switch together
with no `dark:` variants. The check fails if a palette colour has no dark
value. Inverted bands derive `muted`, `line` and `surface` with
`color-mix()`, so the browser floor is Chrome 111, Safari 16.2 and Firefox
113; older browsers show the light values inside a dark band. Accepted.

**Contrast is checked, not eyeballed.** Two sites recomputed
contrast for approved pairings. *Here:* `custom.contrast` lists the pairs; the
check fails below the floor in either scheme, and `/stylebook` shows the
numbers. The list is the pairings the design uses (text and links on the
page and on a quiet band), not every combination of nine colours. Traced
before the first design with a large colour field was applied: the
required list asked `accent` to pass as text on the page, which no block
a new project keeps sets, so a bright ground would have been refused
until it was dulled into a text colour. *Here:*
`primary` and `accent` must pass as text only where theme.json or a block
sets them as text (`Design\required_contrast()`); axe measures what the
pages really show.
Inverted bands derive their colours, so axe measures them on the pages
that have them.

**Template parts meet edge to edge.** WordPress puts the root block gap
above every top-level part (`:where(.wp-site-blocks) > *`), so a coloured
band at the end of a page stood a strip of page background away from a
dark footer. *Here:* `blockstudio/global/global-styles.css` zeroes the
margin on `.wp-site-blocks > *`; parts and bands carry their own padding,
and every page in the browser checks fails if a gap comes back.

**Read what WordPress prints, not just what the theme writes.** The gap
between parts was one rule among many in core's own stylesheets; a pass over
all of them found the same gap between full-width core blocks, groups with
a background and no padding, and light-mode literals (`#f0f0f0` table
stripes, `#fff` search and navigation backgrounds) that broke the dark
scheme. *Here:* `global-styles.css` repoints them at the palette, and the
fixture landing page carries those blocks so the dark-scheme axe run and
the edge-to-edge check see them.

## Pages, sync and caches

**Pages sync only on deploy.** Nothing syncs on a request, on cron, on theme
activation or in wp-admin; a failed sync is a deploy problem.
*Here:* `scripts/post-deploy.sh` runs `wp bs pages sync` and fails the deploy
on any page error. Pages that disappeared are trashed only after a clean pass.

**A plain sync keeps editor changes in keyed blocks.** Use `--authoritative`
when files must win, such as resetting staging or replacing placeholder
copy.

**Prerendered HTML outlives a sync.** Static prerendering keys on the theme
version, not page content, so a sync reported success while the old page was
still served (on two sites). Purging only the current cache
namespace also left the previous build up. *Here:* `inc/pages.php` purges the
prerender and Tailwind caches across every namespace on each sync, and the
post-deploy script purges and warms when prerendering is on.

**Blockstudio stores absolute page paths.** On InstaWP, WP-CLI runs in a
jailed shell that sees `/web/...` while PHP-FPM sees `/home/<user>/web/...`,
so every stored path raised an open_basedir warning. *Here:*
nothing to do. Since 7.7.15 Blockstudio stores theme-relative locations
(`theme:pages/about`), so the rebasing filter that site needed is gone. If a
stored path ever starts with `/` again, the bug is back.

**Every page got the same lastmod.** Blockstudio rewrites a page when its
fingerprint moves, the sync engine version included, so an update stamped one
date on every page and the sitemap lost its meaning. *Here:* a page
keeps its modified date unless its own source changed.

**A fresh install shows posts at `/`.** *Here:* the first sync points the
front page at `home` and the posts page at `blog`, and leaves a choice made in
wp-admin alone.

**Pages have no excerpt.** The SEO plugin only reads excerpts from post types
that support them, so a page.json `description` was stored and ignored. *Here:* pages support excerpts and the sync copies `description`
into it.

**`blockstudio.json` overrides only the keys it declares.** A value saved
earlier on the Blockstudio settings screen keeps applying until the file
declares that key. When a setting behaves oddly, check `wp bs settings`.

**Staging lies for a moment.** During an InstaWP deploy, pages can come back
as empty 200s for about 20 seconds, and edge caches keep pages for minutes.
Retry before calling something broken.

**Perfmatters' Remove Unused CSS keeps old rules.** Its used CSS must be
cleared after a deploy that changes CSS, and selectors for markup built in
JavaScript must be excluded, or they are deferred and look like a
regression.

## Behaviour and content

**JavaScript only enhances.** Every page is readable and usable without
it. *Here:* the phone menu is a `<details>` disclosure; the script
only adds Escape. The colour scheme switch stays hidden until its script runs,
because without it there is nothing it could do.

**Navigation in code, links that cannot 404.** Three sites defined links in PHP and dropped any whose page was not
published, so a page shows in the menu on the deploy that publishes it.
*Here:* `inc/nav.php`. A site whose editors must manage menus swaps in
`core/navigation`.

**Blocks stay cache-safe.** No per-visitor output on ordinary pages; anything
that reads the user or session is an island (`"island": "dynamic"`) so a
cached page is the same for everyone.

**Remote data is fetched on the server, cached, with the last good copy.**
Third-party data was fetched on a schedule or with a transient, never on
render, and a failed fetch kept the previous value.

**Plugins that build their UI once.** WS Form builds its forms when its script
starts, so a form injected after load is never built; render it with the
page, hidden, and reveal it.

**SEO belongs to the SEO plugin.** The theme prints no meta tags; it feeds the
plugin (excerpts, social images through its filters) instead.

**Fonts are self-hosted and preloaded.** No Google Fonts. *Here:* fonts are
`fontFace` entries in theme.json, and `inc/setup.php` preloads each family's
upright face.

**Motion can be stopped.** Anything that moves for more than five seconds
gets a pause control, and reduced motion is respected (WCAG 2.2.2).
*Here:* `blockstudio/global/global-styles.css` honours reduced motion.

**A page that scrolls sideways passes everything else.** A header whose
links did not fold at phone width, and a proposal sketch whose heading was
set at its desktop size, were both wider than the screen; axe, the
landmarks and the PHP log had nothing to say about either. *Here:*
`checkPage()` fails a page wider than its window, at both widths, and a
sketch's stylesheet writes fluid sizes as the site will print them.

**Copy states facts.** No invented social proof, no player or customer counts
until there is a source, no filler.

## Code structure

**Hooks belong in one visible place.** Files that add hooks as they load
make it impossible to tell what runs without reading every file, and a
closure cannot be removed by a child theme or plugin. One site moved to
namespaces; Human Made's Altis codebases put each feature in a namespace with
a `bootstrap()` that adds its hooks. *Here:* every `inc/` file is
its own `Starter\Feature` namespace; each one that hooks does it in a
`bootstrap()` called from `functions.php`, with named callbacks, and helper
files (`tokens`, `blocks`, `nav`) have none. The check fails on a top-level
`add_action`/`add_filter`.

**Untyped JSON spreads `mixed` everywhere.** Reading theme.json with
`wp_get_global_settings()` in four places gave PHPStan's strictest level 100
findings, one per array access. *Here:* `Starter\Tokens` narrows the JSON
once into typed maps (`palette()`, `spacing()`, `dark_palette()`...), and
everything else reads those.

**A shared field group is a file, not a copy.** Blockstudio Plus's blocks all
take the same section options from one `fields/section/field.json`.
*Here:* `blockstudio/fields/band/` (tone, width, space), its values checked
by `Starter\Blocks\band()` and styled by literal `data-[...]:` classes in
the block's markup; a new full-bleed block reuses both.

**Tailwind classes in PHP strings are never checked.** Blockstudio's PHPStan
reads utilities only in markup `class` attributes. A made-up class held in a
PHP variable or a helper's map passed the analysis (outside review of 0.1.1).
*Here:* classes are written in the attribute (a ternary of literals is
seen), and values switch them through `data-*` attributes.

**An inserter without patterns sends editors to core blocks.** With core
patterns off (they are styled for core's defaults), editors had nothing to
start from but bare core blocks that ignore the theme's bands and tokens.
*Here:* `bs-patterns/` holds sections built from the theme's blocks (page
opening, cards, FAQ, call to action, text), in the theme's own inserter
category. They live in `bs-patterns/`, not `patterns/`: WordPress scans
`patterns/` recursively for its own pattern files and logs a notice for
every Blockstudio `index.php` there.

**Store names follow block names.** Blockstudio's analysis expects a block's
Interactivity store to carry the block's name, and it makes the store easy to
find. *Here:* `starter/site-header`, `starter/theme-toggle`; Blockstudio
PHPStan enforces it.

## Process

**One version, three places.** `Version:` in style.css, `STARTER_VERSION` and a
CHANGELOG entry change together; deploy checks wait for the new style.css
version and the release tag comes from it.
*Here:* the check fails when they disagree.

**Tools in the theme folder are on the web.** A host that deploys the
repository serves every file in it, so `scripts/tokens.php` could be run by
any visitor and rewrite `tailwind.css`, and `scripts/check.php` would walk
the theme for them. *Here:* each PHP tool in `scripts/` and `tests/` exits
unless it runs from the command line (or from WP-CLI, for the ABSPATH-guarded
runbook scripts), the check fails on one that doesn't, and the development
tools are left out of the release zip.

**The release zip is guarded.** `git archive` with `export-ignore`, then a
check that runtime files are in and dev files are out. *Here:*
`.github/workflows/release.yml`, which also bundles Blockstudio in `vendor/`.

**Test the deploy, not just the code.** One site's CI installs WordPress from
scratch, syncs pages and runs axe and Lighthouse on every page. *Here:* the
browser job installs, runs `scripts/post-deploy.sh` exactly as a deploy does,
then checks every template at two widths, and the dark scheme with axe
on the front page.

**A check earns its place by catching something.** Every check, script and
document is copied into each new project, and each one can fail for reasons
unrelated to the site. In this theme's first week, the checks that caught
real problems were Blockstudio PHPStan, the browser run (PHP errors, axe)
and the rules born of production incidents. A local-environment setup
nobody ran, a translation drift check, a field-rename script no project had
needed and a Lighthouse run on every pull request caught nothing and were
taken out (0.7.1). *Here:* a new check needs a story in this file first;
Lighthouse runs by hand before a launch.

**A starting point is not a look.** Sites an agent built from this theme
came out as the theme itself with a new primary colour: the same Archivo
type, the same hero, cards, FAQ and CTA in the same order, the same header
and footer. The playbook asked for the smallest site that passed the checks,
the only design instruction was "set the palette", and each block had
one layout, so sameness was the cheapest correct answer every time.
*Here:* a design step comes before any page (`composer design`): the owner
picks one of two designs an agent proposes, the seed (`design.json`)
records the layouts and the home page's story with a job per section.
The check fails a site whose parts or home page wander from the
seed, and a site
that still matches the boilerplate's frozen fingerprint on two of palette,
type and home (0.8.0).

**A list to pick from is a look, however long.** The design step first
offered directions (a type pairing, a palette recipe, a rhythm), then
home page outlines and a font library, and each time sites looked alike
the answer was more to pick from: more directions, more fonts, named
grounds and button kinds. Sites built from the same list shared it. The
codebase had filled with opinions on what to design. *Here:* the theme
ships no direction, outline, font library or named preset. The playbook
says how to decide each value for the site in front of you, the agent
writes the values, and the tools only check what can be checked: every
token name has a value, contrast passes, the site's blocks are its own
(0.10.0).

**Blocks to place become the site.** Three sites built after the design
step each passed
every check, wrote two blocks of their own, and still read as one theme in
three skins. Each had the same header, the same opening (eyebrow, heading,
line of text, two links beside an empty image slot), the same full-width
bands stacked down the page and the same footer, because the seed chose
among the boilerplate's layouts and the playbook said to reach for its
blocks first. The two own blocks sat inside the boilerplate's band, so
they changed a section and not the page. Measured afterwards, no site
block was a copy of a boilerplate block; the sameness was the page made
from the same parts. *Here:* the boilerplate's blocks are worked examples
of the methods. A new project keeps them in `reference/`, outside the
running theme, so the first thing on the screen is not theirs. The seed
starts from a concept with moves a visitor can point at; the header and
the home page's opening are always the site's own, other sections are
the site's own unless `reuse` gives a reason (at most a third), and each
proposal is shown to the owner as a sketch before anything is built. The
browser tests know a header by its landmarks and `data-header-action`,
not by one block's class names, so a header a site writes is held to the
same behaviour (0.9.0).

**Measure before writing a rule.** The plan for those three sites included
a check that a site's block is not a copy of the boilerplate's. Measured
first, on all six blocks the three sites had written: none was close (the
nearest shared three quarters of its elements in order and under half its
classes with a boilerplate block), and two of the boilerplate's own
blocks are more alike than that. A rule tuned to catch those sites would
have failed honest work and still missed the cause, which was the page
and not any block. *Here:* the rule that shipped is narrow, a block with
the same elements in the same order (0.90) and the same classes (0.70) as
a reference block, which only copy and rename reaches; its two
calibration cases are unit tests, and its docblock says what it does not
judge (0.9.1).

**What every page carries is the frame, not the design.** The first site
built with its own blocks throughout (eight
blocks and none of the boilerplate's) showed what the boilerplate still
put on every site. The design step scaffolded each inner page as a bare
heading and a paragraph, so the build invented a title block and a text
column unprompted, and a page made of only those two passed the rule that
asks each page for a section of the site's own. Its name in the header
was the boilerplate's bold sans until the site overrode the brand
component in CSS, and the light and dark switch was a pill on a site with
square corners. The browser tab said the installer's name, the page the
main action led to had no way to get in touch because nobody had asked
for one, and the stylebook showed none of the site's blocks. *Here:* the
seed names the title and text column (`inner.title`, `inner.body`),
`--apply` writes them as working stubs and scaffolds pages inside them,
and the check does not count them as a page's section. The `brand`
component sets no type or colour and the switch takes its corners from
the radius tokens and its type from around it. The deploy sets the site's
title from `site.name`; `site.contact` is in the seed, asked for before
building, and a seed without it is not applied; `--apply` lists the
site's blocks on the stylebook (0.9.3).

**A command that succeeds must not have deleted work, or guessed.** An
outside review ran the tools the way an author does and found three
successes that were not. A home page with one heading changed, in a theme
then adopted and applied, came back as placeholders: the design step
decided a page was still the boilerplate's by its sections and their
order, and a page someone wrote can have both. A designed site installed
from the release zip never got its title, because the deploy read the
seed and the zip leaves the seed out. And a deploy whose sync printed
something other than its report counted zero changes and said it was
done. The unit tests compared lists in the tools' source; none ran them.
*Here:* `--apply` replaces the home page only in a new project, only
while the file is byte for byte the one the project started with (its
hash is in the seed until then), and never in an adopted theme. The
deploy reads the title from `scripts/deploy.json`, which `--apply` writes
and the zip carries. `scripts/post-deploy.sh` checks every stage and
stops, naming it and what was already written, on a report it cannot
read. `tests/php/LifecycleTest.php` runs new project, apply, edit and
apply again on a throwaway copy, and `tests/php/DeployTest.php` runs the
deploy against a stand-in for WP-CLI (0.9.6).

**Empty image slots are part of the design.** Without real photographs, the
same sites used grey boxes or none, and the first instinct of an agent is a
stock photo, which is worse: it looks like every other site and promises a
place that isn't the business's. *Here:* no stock photos; an empty slot is
`starter/placeholder`, the palette and theme.json's motif, with a label
saying what the real image should show, and the owed images are listed in
the seed for the owner.

**A warning nobody fails on is a warning everybody keeps.** The first site
built from this theme started with 12 lint warnings it had inherited, while
the playbook said a finished site has no findings; nothing told it which
were its own. *Here:* `composer lint` fails on warnings, and a rule that
does not fit a kind of file is switched off for that path in
`phpcs.xml.dist`, with the reason beside it.

**Don't delete what looks unused.** Content, plugin settings (Perfmatters,
Meta Box, menu items) and published block names reference theme classes and
files. Check the database before removing a content-facing class or renaming
a block that content uses.

**Migrating a classic site** is its own project: hybrid mode, one page type
per PR, the Classic Editor kept on, a legacy-content stylesheet only for
classes published posts still carry. Write the playbook in that project's
AGENTS.md and CHANGELOG as you go.

**What a designer looks at is someone's work.** The studio's first runs
gave its designers screenshots of live websites the agent found by search:
an encyclopedia article, a catalogue, a typography book's site. Nobody who
made those pages had agreed, nothing credited them, and in one run a
diagram on one of them became four of five first screens. A rule against
competitors and a critic shown the pages narrowed it but could prove
nothing. *Here:* `composer design -- --refs` never takes a page's
address. It uses the owner's own material first, each file with how it is
the owner's to give, then objects from open collections fetched by id,
each item's own rights field read and passed only for CC0, public domain
or CC BY. Every input is recorded in `lineage.json`, nothing fetched
ships, and the check fails on a shipped asset without a credit or a site
without its credits page.
