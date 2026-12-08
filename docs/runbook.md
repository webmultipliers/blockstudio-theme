# Runbook

What to do when a change reaches content that already exists: a field
renamed, a page renamed or removed, a page that drifted from its file, a
staging site that should match `main` again. Each section says what owns the
content, the commands, and how to check. Commands run from the WordPress root
with WP-CLI; add `--path=...` elsewhere. Tested on Blockstudio 7.7.15.

## Who owns what

| Content | Owner | A deploy's sync… |
| --- | --- | --- |
| Templates and parts | The files, until someone customizes one in the Site Editor; then the customization wins | does nothing (they are read from files on each request) |
| Page with `templateLock: "all"` | Its files in `pages/` | rewrites it when its files changed |
| Page with `templateLock: false` | Files, except blocks with a `key`, whose content editors own | rewrites unkeyed blocks, keeps editors' keyed content |
| Page with `"sync": false` | Editors | leaves it alone |
| A page's title, slug, type, parent | Its `page.json` | puts them back, with a warning naming the field |
| A page's status (draft, private, published) | WordPress, after the first sync | never changes it, even with `--authoritative` |
| Patterns in `bs-patterns/` | The files (registered in memory, never stored) | nothing to do |
| The look (tokens, header and footer layouts, home story) | `theme.json` and `design.json`, applied by `composer design -- --apply` and committed | nothing: it is already in the files the deploy ships |
| The site's title, on a designed site | `design.json` `site.name`, written to `scripts/deploy.json` by `composer design -- --apply` | puts it back when it differs |
| Which page is the front page and the posts page | The files: the first sync points them at `pages/home` and `pages/blog` | sets them when unset |
| Posts, media, users, menus, every other setting | The database | never touches them |

One rule surprises people: **a sync writes a page only when its files
changed.** Blockstudio stores a fingerprint of each page's sources and skips
pages whose fingerprint matches, even with `--authoritative --full`. A file
page edited in wp-admin, or by a script, keeps the database copy until its
files change or its fingerprint is cleared (see "A page drifted from its
file").

## Changing a block field

Blockstudio stores a block's fields in the block comment
(`<!-- wp:starter/cards {"blockstudio":{"attributes":{...}}} -->`) and never
rewrites stored values when `block.json` changes.

- **Adding a field** is safe: it needs a `default` (the check enforces it),
  and existing blocks render with that default.
- **Changing a default** changes every block that never set the field. Say so
  in the changelog.
- **Renaming a field** (or a select option's value) leaves the old value
  stored and unread, and the block shows the new field's default. Prefer
  changing only the label, which is free. If the name must change, do it in
  one pull request:
  1. Rename the field in `block.json`, in the block's `index.php`, and in
     every source that sets it: `grep -rn '"old"\|old=' pages bs-patterns templates parts`.
     Pages their files own outright follow on the next sync.
  2. Find stored uses outside the files:
     `wp db query "SELECT ID, post_type FROM wp_posts WHERE post_content LIKE '%wp:starter/cards %\"old\"%'"`.
     None (the usual case on a new site): done.
  3. Some: move them once with a short `wp eval-file` script for that
     project (`parse_blocks()`, rename the key in
     `attrs.blockstudio.attributes`, `serialize_blocks()`,
     `wp_update_post()` so each post gets a revision), dry run first. The
     changelog names the field, old and new name, and the command.
- **Removing a field**: grep the sources as in step 1. Stored values become
  inert and render nothing; leave them, or rename them away first if the
  field might come back with another meaning.
- **Renaming or removing a block**: don't, while content uses it. Content
  with an unknown block name shows an "unsupported block" in the editor and
  nothing on the page. Keep the old block as a thin alias (render the new
  one with `bs_render_block()`) until no content references it.

## Renaming or moving a page

The page's identity is its `name`. Change `slug` (or `parent`) and keep
`name`: the sync updates the same post (same ID, same menu items), and
WordPress's old-slug redirect sends the old URL to the new one with a 301.
Changing `name`, or moving the folder to a new name, makes a new page and
trashes the old one, so its ID and old-slug redirect are lost. To pin an ID
across environments, set `postId` in `page.json`.

## Getting back a page a sync removed

A page whose folder disappears is moved to the trash, only after a sync pass
with no errors, so a broken release never removes pages.

- **Removed by mistake:** put the folder back and deploy. The sync restores
  the trashed post (same ID, slug and status from `page.json`). Check the
  URL returns 200. If the slug changed while the page was in the trash,
  the restore can bring back the old slug: run `wp bs pages sync` once more.
- **Removed on purpose, wanted back as a database page:**
  `wp post list --post_type=page --post_status=trash`, then
  `wp post update <id> --post_status=publish --post_name=<slug>`. It is no
  longer synced.

## A page drifted from its file

The page shows something its files don't say, because it was edited in the
database. On any environment, production included:

```sh
wp post meta delete <id> _blockstudio_page_fingerprint
wp bs pages sync
```

That rewrites the page from its files the way a changed file would: keyed
blocks editors own on `templateLock: false` pages keep their content. Use
`--authoritative` to replace those too.

A template or part that ignores its file has a Site Editor customization:
reset it in Appearance > Editor > Templates (or Patterns, for parts).

## Resetting staging to `main`

When staging should be exactly what the files say (after experiments, before
a review, after copying production down):

```sh
bash wp-content/themes/<theme>/scripts/post-deploy.sh --reset
```

It removes this theme's Site Editor customizations of templates and parts
and its saved global styles, clears every page's fingerprint, syncs with
`--authoritative --full`, and lists the pages it put back. Posts, media,
users, menus and settings are untouched.

It refuses where `wp_get_environment_type()` is `production`, which is also
WordPress's answer when nothing is set. Set it on the staging site once, in
`wp-config.php`:

```php
define( 'WP_ENVIRONMENT_TYPE', 'staging' );
```

A copy of production pulled down to staging carries production's
`wp-config.php` values only if the host copies the file: check after each
pull, then reset.

## Adopting `design.json` on an existing site

A site started before 0.8.0 has no `design.json`, and `composer check`
fails until it has one. Nothing on the site needs to change:

1. `composer design -- --adopt` writes a seed from the part layouts and
   the home page's sections. It changes no other file; the colours, fonts
   and sizes stay where they are, in theme.json.
2. Fill in what it cannot read: `site`, `voice`, and a `job` for each
   home section.
3. `composer check`. Commit `design.json` alone.

An adopted seed has `status: "adopted"`: the site keeps its blocks where
they are and the rules it was built under, and the rules for a site that
designs its own blocks (`docs/playbook.md`, step 4) do not apply to it.
A seed written before 0.10.0 loses its `direction`, `palette`, `type`,
`rhythm`, `shape` and `motif` keys on the next
`composer design -- --apply`; `theme.json` keeps the values it has.

The distance rule applies to an adopted site too, so a site that really is
the boilerplate in new colours fails it; that is the point. Change
theme.json (type) or the home page's composition, in its own pull request with
screenshots.

## Changing the design later

A colour, font or size changes in `theme.json`, then `composer tokens`
(and `composer design -- --prune` after dropping a font). The parts and
the story change in `design.json`, then `composer design -- --apply`.
Apply rewrites the part layouts; it does not touch pages once they are the site's
own, so a new home story means editing `pages/home/index.php` in the same
pull request (the check fails until page and seed agree). A visual change:
call out the pages it affects, with before and after screenshots.

## Rolling back a release

Deploy the previous commit (or upload the previous release zip) and run
`scripts/post-deploy.sh`. Pages follow the files back. Field values moved by
a rename script stay moved; each changed post has a revision from before
the move where its type keeps revisions.
