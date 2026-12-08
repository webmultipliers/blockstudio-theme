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
#    Before the sync, the site's title is set from design.json (`site.name`)
#    when the design is the site's own (status "set"): the name is part of the
#    design, and a fresh install is otherwise called whatever the installer
#    typed. A title changed in wp-admin is put back by the next deploy;
#    change it in design.json.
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

if [ "$reset" = 1 ]; then
	reset_script="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/reset-staging.php"
	"${wp_cmd[@]}" eval-file "$reset_script" snapshot
	"${wp_cmd[@]}" eval-file "$reset_script"
	sync_args+=(--authoritative --full)
fi

site_name=$(php -r '
	$d = json_decode((string) @file_get_contents($argv[1]), true);
	echo is_array($d) && "set" === ($d["status"] ?? "") && is_string($d["site"]["name"] ?? null) ? trim($d["site"]["name"]) : "";
' "$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/design.json")
if [ -n "$site_name" ] && [ "$("${wp_cmd[@]}" eval 'echo wp_specialchars_decode( (string) get_option( "blogname" ), ENT_QUOTES );' 2>/dev/null || true)" != "$site_name" ]; then
	"${wp_cmd[@]}" option update blogname "$site_name" > /dev/null
	echo "Site title: $site_name"
fi

if ! "${wp_cmd[@]}" "${sync_args[@]}" > "$report"; then
	cat "$report"
	echo "Page sync failed. Live pages were left as they were." >&2
	exit 1
fi

read -r changed summary < <(php -r '
	$r = json_decode(file_get_contents($argv[1]), true) ?: [];
	$n = (int) ($r["created"] ?? 0) + (int) ($r["updated"] ?? 0) + (int) ($r["removed"] ?? 0);
	printf("%d discovered=%d created=%d updated=%d unchanged=%d removed=%d\n", $n, $r["discovered"] ?? 0, $r["created"] ?? 0, $r["updated"] ?? 0, $r["unchanged"] ?? 0, $r["removed"] ?? 0);
' "$report")
echo "Pages: $summary"

if [ "$reset" = 1 ]; then
	"${wp_cmd[@]}" eval-file "$reset_script" report
fi

prerender=$("${wp_cmd[@]}" eval 'echo class_exists("\\Blockstudio\\Settings") && \Blockstudio\Settings::get("performance/staticPrerender/enabled") ? "on" : "off";' 2>/dev/null || echo off)

if [ "$prerender" = "on" ]; then
	if [ "$changed" -gt 0 ]; then
		"${wp_cmd[@]}" bs prerender purge
	fi
	# Warm in bounded passes until one warms nothing; leftovers fill on the next visit.
	for _ in $(seq 1 50); do
		warmed=$("${wp_cmd[@]}" bs prerender warm | php -r '$r = json_decode(stream_get_contents(STDIN), true); echo (int) ($r["warmed"] ?? 0);')
		[ "$warmed" -gt 0 ] || break
	done
fi

echo "Post-deploy done. Purge the host or CDN cache now if the site has one."
