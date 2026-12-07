#!/usr/bin/env bash
# Content the browser checks need beyond a fresh install, so every ordinary
# kind of WordPress URL has a page to test: a category with a description,
# a tag, an author with a biography, a dated post, a sticky post, and a pair
# of posts for previous/next. Run once, after scripts/post-deploy.sh:
#
#     bash tests/fixtures.sh --path=/path/to/wordpress
#
# Test data only: not part of a deploy, and excluded from the release zip
# with the rest of tests/. Safe to run twice (it checks before creating).
set -euo pipefail

wp_cmd=(wp "$@")

if [ -n "$("${wp_cmd[@]}" post list --post_type=post --name=fixture-dated --format=ids)" ]; then
	echo "Fixtures already present."
	exit 0
fi

"${wp_cmd[@]}" user update 1 --display_name="Ada Writer" --description="Writes the example posts. This sentence is the author biography an author archive shows." --quiet
"${wp_cmd[@]}" term create category Guides --slug=guides --description="Longer pieces that explain how something works." --quiet
cat_id=$("${wp_cmd[@]}" term get category guides --by=slug --field=term_id)

"${wp_cmd[@]}" post create --post_type=post --post_status=publish --post_name=fixture-dated \
	--post_title="A post from June 2025" --post_date="2025-06-15 10:00:00" \
	--post_content="<!-- wp:paragraph --><p>Dated so the month archive /2025/06/ always has a post.</p><!-- /wp:paragraph -->" \
	--post_category="$cat_id" --tags_input="examples" --quiet

sticky=$("${wp_cmd[@]}" post create --post_type=post --post_status=publish --post_name=fixture-pinned \
	--post_title="A pinned post" --post_excerpt="Sticky, so the blog marks it Pinned." \
	--post_content="<!-- wp:paragraph --><p>This post is sticky.</p><!-- /wp:paragraph -->" \
	--post_category="$cat_id" --porcelain)
"${wp_cmd[@]}" option update sticky_posts "[$sticky]" --format=json

echo "Fixtures created."
