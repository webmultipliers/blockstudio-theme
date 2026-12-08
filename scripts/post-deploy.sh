#!/usr/bin/env bash
# Run after every deploy, from the WordPress root (or pass --path=...):
#
#     bash wp-content/themes/blockstudio-theme/scripts/post-deploy.sh
#
# On InstaWP, set it as the site's post-deploy command. The order matters:
#
# 1. `wp bs pages sync` writes pages/ into the database. Nothing else does:
#    no request, cron run or wp-admin screen syncs pages, so the deploy is the
#    sync point. Run it on every deploy, even when no page seems changed: the
#    sync compares each file with its post and leaves unchanged pages alone.
#    It exits non-zero when any page fails, and pages that disappeared are
#    only trashed after a clean pass, so a broken release never removes pages.
# 2. When pages changed and static prerendering is on, drop the stored HTML
#    and warm it again. Prerendering keys on the theme version, not page
#    content, so a sync alone keeps serving the old pages. (inc/pages.php
#    also purges on the sync hook; this covers a sync that runs elsewhere.)
#    Before the sync, the site's title is set from scripts/deploy.json, which
#    `composer design -- --apply` writes for a designed site (design.json is
#    not in the release zip): the name is part of the design, and a fresh
#    install is otherwise called whatever the installer typed. A title changed
#    in wp-admin is put back by the next deploy; change it in design.json and
#    apply. A theme without that file keeps its title.
#
# Every stage is checked. A sync or warm report that cannot be read, or a
# settings lookup that fails, stops the script with the stage named and what
# had already been written: an unknown result is never reported as "done".
# 3. Purge the host or CDN cache last, so the edge refills from a fresh origin.
#    That step is the host's, not this script's.
#
# --reset (staging and local only) makes the site's theme-owned content
# identical to the files: it removes this theme's Site Editor customizations
# and global styles, forgets every page's fingerprint so each page is
# rewritten even when its files did not change, and syncs authoritatively
# (editor edits inside keyed blocks are replaced too). It lists the pages it
# put back and refuses on a site whose environment type is production.
# Posts, media, users, menus and settings are untouched. See docs/runbook.md.
#
#     bash .../scripts/post-deploy.sh --reset --path=/path/to/wordpress
#
# Uses only wp and php, no jq: not every host has it. WP_CLI overrides the
# wp command, for a local tool that wraps WP-CLI or a phar on its own path:
#
#     WP_CLI="php ~/bin/wp-cli.phar" bash scripts/post-deploy.sh --path=...
#
# It must be WP-CLI itself, not a wrapper that calls `wp` again: a `wp`
# script that runs the local tool's own `wp` command can call itself forever.
set -euo pipefail

reset=0
wp_args=()
for arg in "$@"; do
	if [ "$arg" = "--reset" ]; then
		reset=1
	else
		wp_args+=("$arg")
	fi
done

read -r -a wp_bin <<< "${WP_CLI:-wp}"
wp_cmd=("${wp_bin[@]}" ${wp_args[@]+"${wp_args[@]}"})
sync_args=(bs pages sync --format=json)
report=$(mktemp)
trap 'rm -f "$report"' EXIT

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
done_so_far=""

# Stop, naming the stage that failed and what had already been written.
fail() {
	echo "post-deploy failed at: $1" >&2
	if [ -n "$done_so_far" ]; then
		echo "Already done before it failed:$done_so_far" >&2
	else
		echo "Nothing had been changed." >&2
	fi
	exit 1
}

site_title=$(php -r '
	$d = json_decode((string) @file_get_contents($argv[1]), true);
	echo is_array($d) && is_string($d["site_title"] ?? null) ? trim($d["site_title"]) : "";
' "$here/deploy.json")
if [ -n "$site_title" ]; then
	current_title=$("${wp_cmd[@]}" eval 'echo wp_specialchars_decode( (string) get_option( "blogname" ), ENT_QUOTES );') || fail "reading the site title"
	if [ "$current_title" != "$site_title" ]; then
		"${wp_cmd[@]}" option update blogname "$site_title" > /dev/null || fail "setting the site title"
		done_so_far="$done_so_far the site title was set;"
		echo "Site title: $site_title"
	fi
fi

if [ "$reset" = 1 ]; then
	reset_script="$here/reset-staging.php"
	"${wp_cmd[@]}" eval-file "$reset_script" snapshot || fail "the reset snapshot"
	"${wp_cmd[@]}" eval-file "$reset_script" || fail "the reset"
	done_so_far="$done_so_far this theme's Site Editor customizations and page fingerprints were reset;"
	sync_args+=(--authoritative --full)
fi

if ! "${wp_cmd[@]}" "${sync_args[@]}" > "$report"; then
	cat "$report"
	fail "the page sync (pages that disappeared are only removed after a clean pass)"
fi

# A report that cannot be read is not a report of no changes.
if ! parsed=$(php -r '
	$r = json_decode((string) file_get_contents($argv[1]), true);
	foreach (["discovered", "created", "updated", "unchanged", "removed"] as $k) {
		if (! is_array($r) || ! isset($r[$k]) || ! is_numeric($r[$k])) {
			fwrite(STDERR, "The sync report has no \"$k\" count.\n");
			exit(1);
		}
	}
	printf("%d discovered=%d created=%d updated=%d unchanged=%d removed=%d\n", $r["created"] + $r["updated"] + $r["removed"], $r["discovered"], $r["created"], $r["updated"], $r["unchanged"], $r["removed"]);
' "$report"); then
	cat "$report"
	fail "reading the page sync's report (the sync ran, but what it changed is not known)"
fi
read -r changed summary <<< "$parsed"
echo "Pages: $summary"

if [ "$reset" = 1 ]; then
	"${wp_cmd[@]}" eval-file "$reset_script" report || fail "the reset report"
fi

done_so_far="$done_so_far pages were synced ($summary);"

# "off" is an answer; a lookup that fails is not.
prerender=$("${wp_cmd[@]}" eval 'echo class_exists("\\Blockstudio\\Settings") && \Blockstudio\Settings::get("performance/staticPrerender/enabled") ? "on" : "off";') || fail "reading whether prerendering is on"
[ "$prerender" = "on" ] || [ "$prerender" = "off" ] || fail "reading whether prerendering is on (got: $prerender)"

if [ "$prerender" = "on" ]; then
	if [ "$changed" -gt 0 ]; then
		"${wp_cmd[@]}" bs prerender purge || fail "purging prerendered pages"
	fi
	# Warm in bounded passes until one warms nothing; leftovers fill on the next visit.
	for _ in $(seq 1 50); do
		warm_report=$("${wp_cmd[@]}" bs prerender warm) || fail "warming prerendered pages"
		warmed=$(php -r '$r = json_decode($argv[1], true); if (! is_array($r) || ! isset($r["warmed"]) || ! is_numeric($r["warmed"])) { exit(1); } echo (int) $r["warmed"];' "$warm_report") || fail "reading the warm report (no \"warmed\" count)"
		[ "$warmed" -gt 0 ] || break
	done
fi

echo "Post-deploy done. Purge the host or CDN cache now if the site has one."
