#!/usr/bin/env bash
# Content the theme checks (tests/theme.spec.js) need, so every ordinary kind
# of WordPress URL has a page to test on any site built from this theme,
# whatever its pages/ say:
#
# - posts: a dated post, a sticky post, a post with a comment and a threaded
#   reply, a post with comments closed, a password-protected post;
# - posts in three months over two years, for the date archives' ways
#   around in time (year months, previous and next, up);
# - a category with a description and a child category, two tags that
#   share posts, an author with a biography and a website, an aside;
# - an image with its attachment page turned on;
# - a page on the full-width template, and a posts page if the site has none.
#
# Run after scripts/post-deploy.sh, as many times as you like (each item
# checks before it creates):
#
#     bash tests/fixtures.sh --path=/path/to/wordpress
#
# It writes tests/fixtures.json with the URLs the checks visit that depend
# on the site (the posts page). Test data only: never part of a deploy, and
# excluded from the release zip with the rest of tests/. WP_CLI overrides the
# wp command, as in scripts/post-deploy.sh.
set -euo pipefail

read -r -a wp_bin <<< "${WP_CLI:-wp}"
wp_cmd=("${wp_bin[@]}" "$@")
here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# ID of a post of a type with a slug, or nothing.
find_post() {
	"${wp_cmd[@]}" post list --post_type="$1" --name="$2" --post_status=any --field=ID --posts_per_page=1
}

"${wp_cmd[@]}" user update 1 --display_name="Ada Writer" --description="Writes the example posts. This sentence is the author biography an author archive shows." \
	--user_url="https://example.test/ada" --quiet
author_slug=$("${wp_cmd[@]}" user get 1 --field=user_nicename)

if ! "${wp_cmd[@]}" term get category guides --by=slug --field=term_id > /dev/null 2>&1; then
	"${wp_cmd[@]}" term create category Guides --slug=guides --description="Longer pieces that explain how something works." --quiet
fi
cat_id=$("${wp_cmd[@]}" term get category guides --by=slug --field=term_id)

# A child category, so the hierarchical archive has a way up and a way down.
if ! "${wp_cmd[@]}" term get category setup --by=slug --field=term_id > /dev/null 2>&1; then
	"${wp_cmd[@]}" term create category Setup --slug=setup --parent="$cat_id" --quiet
fi
child_id=$("${wp_cmd[@]}" term get category setup --by=slug --field=term_id)

if [ -z "$(find_post post fixture-dated)" ]; then
	"${wp_cmd[@]}" post create --post_type=post --post_author=1 --post_status=publish --post_name=fixture-dated \
		--post_title="A post from June 2025" --post_date="2025-06-15 10:00:00" \
		--post_content="<!-- wp:paragraph --><p>Dated so the month archive /2025/06/ always has a post.</p><!-- /wp:paragraph -->" \
		--post_category="$cat_id" --tags_input="examples" --quiet
fi
dated=$(find_post post fixture-dated)

# Two more dated posts: one earlier in 2025 (filed under the child category,
# tagged with both tags, so "examples" has a neighbour) and one in 2024.
if [ -z "$(find_post post fixture-nested)" ]; then
	"${wp_cmd[@]}" post create --post_type=post --post_author=1 --post_status=publish --post_name=fixture-nested \
		--post_title="A post from March 2025" --post_date="2025-03-02 09:00:00" \
		--post_content="<!-- wp:paragraph --><p>Filed under a child category.</p><!-- /wp:paragraph -->" \
		--post_category="$child_id" --tags_input="examples,notes" --quiet
fi
if [ -z "$(find_post post fixture-older)" ]; then
	"${wp_cmd[@]}" post create --post_type=post --post_author=1 --post_status=publish --post_name=fixture-older \
		--post_title="A post from November 2024" --post_date="2024-11-20 08:00:00" \
		--post_content="<!-- wp:paragraph --><p>The year before.</p><!-- /wp:paragraph -->" \
		--post_category="$cat_id" --quiet
fi

if [ -z "$(find_post post fixture-pinned)" ]; then
	"${wp_cmd[@]}" post create --post_type=post --post_author=1 --post_status=publish --post_name=fixture-pinned \
		--post_title="A pinned post" --post_excerpt="Sticky, so the blog marks it Pinned." \
		--post_content="<!-- wp:paragraph --><p>This post is sticky.</p><!-- /wp:paragraph -->" \
		--post_category="$cat_id" --quiet
fi
"${wp_cmd[@]}" option update sticky_posts "[$(find_post post fixture-pinned)]" --format=json --quiet

# Comments: one thread with a reply, newer than the other fixtures so it has
# a previous post to link to.
if [ -z "$(find_post post fixture-comments)" ]; then
	commented=$("${wp_cmd[@]}" post create --post_type=post --post_author=1 --post_status=publish --post_name=fixture-comments \
		--post_title="A post with comments" --comment_status=open \
		--post_content="<!-- wp:paragraph --><p>Comments below, one of them a reply.</p><!-- /wp:paragraph -->" \
		--post_category="$cat_id" --porcelain)
	parent=$("${wp_cmd[@]}" comment create --comment_post_ID="$commented" --comment_author="A Reader" \
		--comment_author_email="reader@example.test" --comment_content="A first comment, from someone without an account." --porcelain)
	"${wp_cmd[@]}" comment create --comment_post_ID="$commented" --comment_parent="$parent" --user_id=1 --comment_author="Ada Writer" \
		--comment_content="A reply, so threaded comments show their indent." --quiet
fi

if [ -z "$(find_post post fixture-closed)" ]; then
	"${wp_cmd[@]}" post create --post_type=post --post_author=1 --post_status=publish --post_name=fixture-closed \
		--post_title="A post with comments closed" --comment_status=closed \
		--post_content="<!-- wp:paragraph --><p>Nobody can comment here.</p><!-- /wp:paragraph -->" --quiet
fi
# An aside, so the post format archive (/type/aside/) has a post: the only
# list that still uses the generic `archive` template on a site without
# post type archives.
"${wp_cmd[@]}" post term set "$(find_post post fixture-closed)" post_format post-format-aside --quiet

if [ -z "$(find_post post fixture-protected)" ]; then
	"${wp_cmd[@]}" post create --post_type=post --post_author=1 --post_status=publish --post_name=fixture-protected \
		--post_title="A protected post" --post_password=fixture \
		--post_content="<!-- wp:paragraph --><p>Only readers with the password see this sentence.</p><!-- /wp:paragraph -->" --quiet
fi

# Attachment pages are off on installs since WordPress 6.4; turn them on so
# the attachment template has a URL. The theme's screenshot stands in for a
# photo.
"${wp_cmd[@]}" option update wp_attachment_pages_enabled 1 --quiet
if [ -z "$(find_post attachment fixture-image)" ]; then
	theme_dir=$("${wp_cmd[@]}" eval 'echo get_stylesheet_directory();')
	image=$("${wp_cmd[@]}" media import "$theme_dir/screenshot.png" --post_id="$dated" --title="Fixture image" \
		--caption="A caption under the image." --desc="A description of the image." --alt="The theme's screenshot" --porcelain)
	"${wp_cmd[@]}" post update "$image" --post_name=fixture-image --quiet
fi

# Core blocks an editor might stack: full-width bands with backgrounds (they
# must meet with no strip between them) and a striped table and a search
# field with WordPress's own colours (they must follow the dark scheme).
landing=$(cat <<'HTML'
<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">A landing page in its own words</h1><!-- /wp:heading -->
<!-- wp:group {"align":"full","backgroundColor":"surface","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull has-surface-background-color has-background"><!-- wp:paragraph --><p>A quiet band.</p><!-- /wp:paragraph --></div><!-- /wp:group -->
<!-- wp:group {"align":"full","backgroundColor":"contrast","textColor":"base","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull has-base-color has-contrast-background-color has-text-color has-background"><!-- wp:paragraph --><p>A dark band right under it.</p><!-- /wp:paragraph --></div><!-- /wp:group -->
<!-- wp:cover {"overlayColor":"primary","isDark":true,"align":"full","layout":{"type":"constrained"}} --><div class="wp-block-cover alignfull is-dark"><span aria-hidden="true" class="wp-block-cover__background has-primary-background-color has-background-dim-100 has-background-dim"></span><div class="wp-block-cover__inner-container is-layout-constrained wp-block-cover-is-layout-constrained"><!-- wp:paragraph --><p class="has-on-primary-color has-text-color">A cover after the bands.</p><!-- /wp:paragraph --></div></div><!-- /wp:cover -->
<!-- wp:table {"className":"is-style-stripes"} --><figure class="wp-block-table is-style-stripes"><table><thead><tr><th>Plan</th><th>Price</th></tr></thead><tbody><tr><td>Starter</td><td>Free</td></tr><tr><td>Team</td><td>Ten</td></tr><tr><td>Agency</td><td>Fifty</td></tr></tbody></table></figure><!-- /wp:table -->
<!-- wp:search {"label":"Search","buttonText":"Search","buttonPosition":"button-inside"} /-->
HTML
)
if [ -z "$(find_post page fixture-landing)" ]; then
	"${wp_cmd[@]}" post create --post_type=page --post_author=1 --post_status=publish --post_name=fixture-landing \
		--post_title="A landing page" --page_template=full-width --post_content="$landing" --quiet
fi

if [ -z "$(find_post page fixture-page)" ]; then
	"${wp_cmd[@]}" post create --post_type=page --post_author=1 --post_status=publish --post_name=fixture-page \
		--post_title="A plain page" \
		--post_content="<!-- wp:paragraph --><p>A page on the default template: its title, then its content.</p><!-- /wp:paragraph -->" --quiet
fi

# A posts page, if the front page is a page and no posts page is set.
if [ "$("${wp_cmd[@]}" option get show_on_front)" = "page" ] && [ "$("${wp_cmd[@]}" option get page_for_posts)" = "0" ]; then
	if [ -z "$(find_post page fixture-posts)" ]; then
		"${wp_cmd[@]}" post create --post_type=page --post_author=1 --post_status=publish --post_name=fixture-posts --post_title="Posts" --quiet
	fi
	"${wp_cmd[@]}" option update page_for_posts "$(find_post page fixture-posts)" --quiet
fi

# URLs the checks cannot guess. Paths, so the file works for any SITE_URL.
"${wp_cmd[@]}" eval '
	$path = static fn( $url ) => wp_make_link_relative( (string) $url );
	$posts = (int) get_option( "page_for_posts" );
	echo wp_json_encode(
		[
			"postsPage"      => "page" === get_option( "show_on_front" ) && $posts ? $path( get_permalink( $posts ) ) : "/",
			"postsPageTitle" => "page" === get_option( "show_on_front" ) && $posts ? get_the_title( $posts ) : "",
			"author"         => $path( get_author_posts_url( 1 ) ),
			"attachment"     => $path( get_permalink( (int) ( get_posts( [ "post_type" => "attachment", "name" => "fixture-image", "post_status" => "inherit", "fields" => "ids", "numberposts" => 1 ] )[0] ?? 0 ) ) ),
		],
		JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
	);
' > "$here/fixtures.json"

echo "Fixtures ready (author: $author_slug). URLs in tests/fixtures.json."
