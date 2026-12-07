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
# 3. Purge the host or CDN cache last, so the edge refills from a fresh origin.
#    That step is the host's, not this script's.
#
# Uses only wp and php, no jq: not every host has it.
set -euo pipefail

wp_cmd=(wp "$@")
report=$(mktemp)
trap 'rm -f "$report"' EXIT

if ! "${wp_cmd[@]}" bs pages sync --format=json > "$report"; then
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
