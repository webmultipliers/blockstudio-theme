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
how shared content lives once (method 8).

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
`max-w-wide`, `font-display`); CSS reads `var(--wp--preset--*)`. The seed
owns those tokens, so a block written this way takes the site's palette,
type and rhythm with no further work, and follows the dark palette and
print styles:

![The split layout again, on the dark palette, with no dark classes in the block](methods/tokens-dark.png)

- No `dark:` variants: the dark palette repoints the same variables.
- The check fails a colour literal anywhere outside `theme.json`.
- If the concept needs a value the tokens lack, add the token (through
  `design.json` when the seed owns the path), not a literal.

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
  published); the brand is the `brand` component;
- a menu that folds on phones is a `<details>`/`<summary>` or a button
  with `aria-expanded`; Escape closes it and focus returns to the control;
- the main action's link carries `data-header-action` and stays on screen
  at phone width without opening the menu;
- with a `light-dark` scheme, the `theme-toggle` component is in the
  header or the footer.

![The reference header folded on a phone: a disclosure, the action outside it](methods/header-folded.png)

The reference `site-header` meets these one way. A masthead, a rail down
the side on wide screens, a single line with the links as an index: all
can.

## 7. Full width, and the page around it

`core/post-content` is full width with a constrained layout, so a block
that should bleed is `alignfull` and sets its own inner width
(`mx-auto max-w-wide px-m`). Template parts meet edge to edge; full-width
neighbours are flush.

The reference `section` is one way to make a band and wrap other blocks.
A site section that sits inside it is counted as the band, not as the
site's (the check says so): give the site's sections their own outer
element, edges and rhythm.

## 8. Content lives once

Words shown on two pages are a block's field defaults, placed in both
pages with no attributes; or a pattern in `bs-patterns/<name>/`, placed
with `<block name="core/pattern" slug="blockstudio/starter-<name>" />`.

Words in a template or part source are compiled once and never
translated. Text every site shows comes from a block, through `__()`.

## 9. Art is drawn, from the palette

No stock photographs. What stands in until the owner's photographs
arrive is drawn for the site, from `concept.stands_in`: inline SVG in
the block, `stroke="currentColor"` or `var(--wp--preset--color--*)`,
`aria-hidden="true"` when it is decoration and a `<title>` when it says
something. The reference `placeholder` is the smallest case (the palette
and the seed's motif); a site's art should be about the trade.

## What the check compares

`scripts/check.php` fails a site block whose markup is a reference
block's with a new name: the same elements in the same order (0.90 or
more alike) **and** the same classes (0.70 or more in common). Two blocks
made by these methods do not come close; the two most alike reference
blocks score 0.86 and 0.49. It is a narrow rule against copy and rename.
It does not judge whether a site looks like the boilerplate: the concept,
the site's own header and opening, and the owner's look at the sketches
do that.
