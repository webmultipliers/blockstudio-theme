# Methods: how a block is made here

For whoever designs a site's blocks (`docs/playbook.md`, step 5). The
boilerplate's blocks are worked examples of these methods, not parts to
place: in this repository they are in `blockstudio/` and make the demo
site; in a new project they are in `reference/blockstudio/`, outside the
running theme.

Each method below says what it is for, shows where a reference block uses
it, and what the checks hold you to. What a block looks like, how it is
laid out and what it is called come from the site's concept in
`design.json`. A site block that uses every method here and looks nothing
like the examples is the goal.

## 1. One job, said in a sentence

A block does one thing for a visitor, and the seed says what
(`home.entries[].job`: "Lets a visitor compare the paper stocks"). Start
from the job and the concept's move it carries, not from a format. "A
grid of cards" is a format; several jobs could use it and most don't need
it.

- Folder `blockstudio/<name>/` with `block.json` and `index.php`;
  `style.css` and `script.js` only when needed.
- `block.json` always has a `"blockstudio"` object. Without it the block
  registers as static and renders nothing.
- No block name is another's name plus a dash (`menu` and `menu-card`
  clash in Blockstudio's tags).

## 2. Fields with defaults, read through the helpers

Every field has a `default`; repeaters have `min` and `max`. A block
placed with no attributes must render something true, because that is
how shared content lives once (method 8). Words that belong to one page
are written in that page, not in the defaults (`docs/playbook.md`,
step 7).

Read fields through `inc/blocks.php`, never as `$a['id']`:

```php
$starter_faq_heading = \Starter\Blocks\text( $a, 'heading' );
$starter_faq_items   = \Starter\Blocks\rows( $a, 'items', 'question' );
```

`text()` for text and selects, `rows()` for a repeater (it drops rows
without the required field), `link_value()` for a link,
`attachment_id()` for an image, `anchor()` for an id a URL fragment
opens. They exist because a repeater row written in a page can leave a
field out, and Blockstudio does not fill it from the default.

Variables are prefixed with the block (`$starter_faq_*`): templates share
scope. Escape at the `echo`.

A group of fields more than one block needs is declared once in
`blockstudio/fields/<name>/field.json` and placed with
`{"type": "custom/<name>"}` (`fields/band` is the example: background
tone and spacing for a full-width band).

## 3. Classes written out, variants by data attribute

Tailwind classes go literally in a `class` attribute. Blockstudio compiles
only what it can read there, and its PHPStan checks only that. A ternary
of whole literals is fine; a class built in a PHP variable is not.

To change a look by a field's value, write the value into a `data-*`
attribute and switch on it:

```php
<section useBlockProps
	class="starter-section alignfull bg-base py-xl data-[tone=surface]:bg-surface data-[space=l]:py-l"
	data-tone="<?php echo esc_attr( $starter_section_band['tone'] ); ?>"
	data-space="<?php echo esc_attr( $starter_section_band['space'] ); ?>">
```

One block, two values of one field:

![The same block with layout "split"](methods/layout-split.png)

![The same block with layout "statement"](methods/layout-statement.png)

A site block does not need layouts at all. It needs them only when the
same job is done two ways on the same site.

## 4. Every value is a token

No colour, size or font is written in a block. Classes name tokens from
`theme.json` (`bg-surface`, `text-contrast`, `border-line`, `gap-m`,
`max-w-wide`, `font-display`); CSS reads `var(--wp--preset--*)`. A block
written this way takes the site's palette, type and spacing with no
further work, and follows the dark palette and print styles:

![The split layout again, on the dark palette, with no dark classes in the block](methods/tokens-dark.png)

- No `dark:` variants: the dark palette repoints the same variables.
- The check fails a colour literal anywhere outside `theme.json`.
- If the concept needs a value the tokens lack, add the token to
  `theme.json`, not a literal.
- Space is the one scale Tailwind keeps: the six spacing tokens (`gap-m`,
  `py-xl`) set the distance between things a visitor reads as separate,
  and Tailwind's numbers (`gap-2`, `px-3`, `h-11`) only the small fixed
  sizes inside one control, such as a button's padding or an icon. A
  number between sections or cards is a distance `theme.json` cannot move.

## 5. Works without JavaScript

Markup does the behaviour wherever markup can. Anything that opens is a
`<details>` with a `<summary>`:

![A disclosure open on the page](methods/details-open.png)

An element that a link's fragment should open gets its id from
`\Starter\Blocks\anchor()`, placed on the content inside the `<details>`
(Chromium opens a disclosure only for a fragment inside it).

JavaScript is for what markup cannot do, through the Interactivity API,
in a store named after the block. The header's script is the example: the
menu opens and closes as a `<details>`; the script only adds Escape and
returns focus.

## 6. The header is a block of the site's

Every site writes its own. The browser tests know a header by its
landmarks, so any design passes that keeps them:

- it is placed by `parts/header`, so it sits in
  `header.wp-block-template-part`;
- its links are in a `<nav>` with an `aria-label`, and come from
  `\Starter\Nav\menu( 'primary' )` (a link shows once its page is
  published); the brand is the `brand` component, which sets no type or
  colour of its own: it is written in the font, size, weight and colour
  of the element you render it in, so decide those there;
- a menu that folds on phones is a `<details>`/`<summary>` or a button
  with `aria-expanded`; Escape closes it and focus returns to the control;
- the main action's link carries `data-header-action` and stays on screen
  at phone width without opening the menu. The opening below it then
  need not show the same button at phone width: two of one action, one
  under the other, is the first thing a phone visitor would see;
- with a `light-dark` scheme, the `theme-toggle` component is in the
  header or the footer. Its corners are the radius tokens and its words
  take the font and weight around it; for any other look, style
  `.starter-theme-toggle` in your block's `style.css`.

Look at it at 390 pixels wide before moving on. A header that reads well
on a desktop often wraps there: the name, the menu control and the action
have to share one line, or fold on purpose.

![The reference header folded on a phone: a disclosure, the action outside it](methods/header-folded.png)

The reference `site-header` meets these one way. A masthead, a rail down
the side on wide screens, a single line with the links as an index: all
can.

## 7. Full width, and the page around it

`core/post-content` is full width with a constrained layout, so a block
that should bleed is `alignfull` and decides its own inner widths.
Template parts meet edge to edge; full-width neighbours are flush.

A full-width ground with one centred column inside it
(`mx-auto max-w-wide px-m`) is the plainest arrangement, and when every
block uses it the page is a stack of identical bands whatever is drawn
in them. Use it where it is the concept's, not by default. The layout
move in the seed (`docs/playbook.md`, step 3) says how this site's page
is put together, and the blocks follow it: a column set off-centre
beside a margin that carries notes or art; a drawing that runs under
the headline and out past the column; a section that overlaps the one
above it; a grid of the concept's own (a ledger's columns, a shelf's
bays). Widths still come from the tokens (`max-w-content`,
`max-w-wide`, the spacing scale), so the page follows the theme when it
changes.

Geometry the utilities cannot say goes in the block's own `style.css`:
a grid with named areas, an overlap, a rotation, an element pinned to
an edge of the screen, a shape cut with `clip-path`. Only geometry.
A colour there is still `var(--wp--preset--color--*)`, a length that is
a space is still a spacing token, and a type size is always a token:
a headline larger than the scale holds means a larger step in
theme.json, not a `font-size` in a block. Whatever it does at desktop
width, the block still fits a phone without sideways scroll.

The reference `section` is one way to make a band and wrap other blocks.
A site section that sits inside it is counted as the band, not as the
site's (the check says so): give the site's sections their own outer
element, edges and spacing.

Inner pages are on the full-width template, which prints no title, so
two blocks of the site's own frame every one of them: the title
(`inner.title` in the seed, `page-title` unless you name it) prints the
page's `<h1>` the way this site sets a title, and the text column
(`inner.body`, `page-body`) holds the page's words in `<InnerBlocks />`
at the site's measure. `composer design -- --apply` writes both as
working stubs and scaffolds each page inside them. They belong to the
concept as much as the home page does: a title under a rule, a column
with a margin note, a sheet with crop marks. Being on every page, they
are the frame and not the section the check asks each page for, and
the concept's move on an inner page (playbook, step 3) is carried by
something else.

## 8. Content lives once

Words shown on two pages are a block's field defaults, placed in both
pages with no attributes; or a pattern in `bs-patterns/<name>/`, placed
with `<block name="core/pattern" slug="blockstudio/starter-<name>" />`
(the check reads a placed pattern as the sections inside it). Two
hand-kept copies drift.

How people get in touch is the same fact in the footer, on the page the
main action leads to and wherever else a block names it, so no block
holds it: each prints `\Starter\Site\contact()`, which reads
`site.json` (`composer design -- --apply` writes it from the seed's
`site.contact`).

```php
<?php $starter_footer_contact = \Starter\Site\contact(); ?>
<?php if ( '' !== $starter_footer_contact['href'] ) : ?>
	<a href="<?php echo esc_url( $starter_footer_contact['href'] ); ?>"><?php echo esc_html( $starter_footer_contact['value'] ); ?></a>
<?php endif; ?>
```

Living once is not showing twice. When the home page summarises
something an inner page covers in full, the inner page shows the full
version and the summary links to it; it does not open with the summary
and then say the same things again below. Two pages share a block when
they show the same thing for the same reason (a product range on the
home page and on the order page), not to fill a page.

Words in a template or part source are compiled once and never
translated. Text every site shows comes from a block, through `__()`.

## 9. Imagery, and art drawn from the palette

No stock photographs, and no grey boxes. Beyond that, what a site's
imagery is comes from its concept, and a drawing is one kind among
several. Each kind has one rule:

- **A field of colour**: a ground from the palette, by its token, with
  the text on it in a pair the contrast check holds.
- **Type as the image**: real text in the page, at a size from the
  scale, never lettering exported as a picture.
- **The owner's photograph**: through `wp_get_attachment_image()` with
  its alt text. One not yet supplied is a slot designed for it and
  listed in `imagery.owed` (below).
- **A pattern or texture**: made in CSS or inline SVG from tokens, and
  hidden from assistive technology.
- **A drawing**: the method in the rest of this section.
- **No image**: the type and the layout carry the page.

What stands in until the owner's photographs arrive comes from
`concept.stands_in`: drawn for the site where this method can draw it,
and a slot designed for the photograph where it cannot (below, "What
can be drawn").

The demo site's art is the worked example: `demo-art`, a component the
`media` block renders for a row that names a scene. Two scenes about what
this boilerplate does (a folder tree becoming a page; one token feeding
many surfaces):

![The demo site's two scenes on the light palette](methods/drawn-art.png)

![The same two scenes on the dark palette, with no second drawing](methods/drawn-art-dark.png)

How it is made, which a site's own art follows:

- **Inline SVG in a block.** No request, and no layout shift: the frame
  has the slot's aspect ratio (`aspect-[3/2]`) before anything paints.
- **Every colour is a token, through classes**: `fill-base`,
  `fill-primary`, `stroke-contrast`, `stroke-line` on the shapes. Not
  `fill="var(...)"`: a presentation attribute does not read a variable.
  The drawing knows no colour, so the dark palette and print follow.
- **One vocabulary.** The same stroke width, the same corner radius and
  three or four shapes in every drawing. That, not the subject, is what
  makes two drawings one site's.
- **Drawn on a small grid**: a `viewBox` of 600 by 400, whole numbers in
  steps of ten. A scene is a dozen elements and a person can edit it.
- **Words in a drawing shrink with it.** A label in the SVG scales with
  the `viewBox`, so a drawing 680 wide shown at a phone's 390 halves its
  lettering. Labels a visitor needs go in HTML beside the drawing (a
  legend, a caption); lettering inside it is texture and may be hidden
  below `sm`. Look at the drawing at 390 before calling it done.
- **Decoration is hidden** (`aria-hidden="true"` on the frame,
  `focusable="false"` on the SVG). Art that says something a visitor
  needs gets `role="img"` and an `aria-label` instead. `data-art` names
  the scene, for tests and for the list of photographs still owed.

```php
<svg class="block size-full fill-none stroke-contrast" viewBox="0 0 600 400"
	stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false">
	<rect class="fill-base" x="360" y="60" width="190" height="280" rx="6" />
	<rect class="fill-primary stroke-primary" x="380" y="160" width="150" height="80" rx="6" />
	<path class="stroke-line" d="M380 270H530M380 290H530M380 310H460" />
</svg>
```

### What can be drawn

The method draws diagrams, not likenesses: a few straight lines, circles
and arcs on a coarse grid, in one stroke. That is enough for a plan, a
section, a schedule, a scale or a ruler, a count, a map, a mark, lettering,
or the business's process as boxes and lines. It is not enough for a
likeness of a thing: an instrument, a tool, a vehicle, a building, food,
an animal, a person, a hand. Those are recognised by curves that have to
be right, and a drawing that gets them almost right looks wrong to the
people the site is for.

Before drawing, ask of each piece of art:

- **Can it be drawn on the 600 by 400 grid in about a dozen elements,
  with a ruler and a compass?** A pipe with holes along it, yes; the horn
  those holes are in, no.
- **Is it a diagram of the object or a picture of it?** Draw the parts
  the work is about (the holes, the seams, the layers, the steps) and
  leave out the outline that says what the whole thing looks like.
- **Would someone who knows the object wince?** If the answer might be
  yes, it is not drawn.

When the concept's object fails these, it is a photograph owed, not a
drawing to attempt. Put it in `imagery.owed` with what it should show,
and design the slot it will fill: a frame at the photograph's shape, in
the site's own rules and type, with a caption that says what will be
there ("Fig. 2: the bench, keys off"). The drawn art then works around
it: the measures, labels and marks that a diagram can carry. A slot that
is plainly waiting for a photograph reads as intended; a drawing that
almost works reads as a mistake.

The bar for a site's art, where it draws any:

- it is a diagram or a mark the method can draw, not a likeness (above);
- it comes from one of the concept's moves. A wave, a grid or a dot
  pattern that would suit any business does not count;
- it appears in at least two places on the home page, in different forms
  (a scene in the opening and a small mark on a section; two scenes in
  one hand);
- every colour is a token, so it follows the palette and the dark palette;
- it is in the sketch, so the owner sees it before the build.

The demo's scenes are about this boilerplate and belong to no other
site: a site draws what its own business makes or does.

The reference `placeholder` (the palette and theme.json's
`custom.motif` at the image's shape) is what a slot shows when nothing has been drawn for it
yet. It is a fallback, not art. A site's own slot for a photograph owed
is different: it is designed for that site and says what will fill it.

## What the check compares

`scripts/check.php` fails a site block whose markup is a reference
block's with a new name: the same elements in the same order (0.90 or
more alike) **and** the same classes (0.70 or more in common). Two blocks
made by these methods do not come close; the two most alike reference
blocks score 0.86 and 0.49. It is a narrow rule against copy and rename.
It does not judge whether a site looks like the boilerplate: the concept,
the site's own header and opening, and the owner's look at the sketches
do that.
