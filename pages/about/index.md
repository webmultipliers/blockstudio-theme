This page is Markdown. Blockstudio turns it into core blocks when the deploy runs `wp bs pages sync`, so editors see paragraphs and headings, not a code block.

## Why a page lives in a file

A page in `pages/` is reviewed in a pull request like code, deployed with the theme, and identical on every environment. The database holds a copy that the next sync refreshes.

## When it should not

Content that editors change every week belongs in the database. Leave it out of `pages/`, or set `"sync": false` in its `page.json` once it has been created.
