#!/usr/bin/env bash
# Runs after `npm run env:start` (wp-env's afterStart, .wp-env.json). Makes
# the local site what CI tests: this theme active, pretty permalinks, pages
# synced by scripts/post-deploy.sh as a deploy syncs them, and the test
# content from tests/fixtures.sh. Safe to run on every start: each step
# leaves a site that already has it alone.
#
# wp-env (pinned in package.json's `wp-env` script and run through npx, so
# CI's `npm ci` never installs it) mounts this folder as the theme and runs
# WP-CLI in its `cli` container: the scripts run there, against the
# container's WordPress.
set -euo pipefail

theme=blockstudio-theme
here="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

if [ ! -f "$here/vendor/autoload.php" ]; then
	echo "Run 'composer install' first: the theme loads its bundled Blockstudio from vendor/." >&2
	exit 1
fi

wp_env() {
	npm run --silent --prefix "$here" wp-env -- "$@"
}

# Docker (the default) runs commands in wp-env's `cli` container. The PHP
# runtime (`npm run env:start -- --runtime=php`, no Docker) has no `run`, so
# its site is reached with the WP-CLI on this computer instead.
status=$(wp_env status 2>/dev/null || true)
if grep -q 'runtime: php' <<< "$status"; then
	site="$(sed -n 's/.*install path: //p' <<< "$status")/php"
	command -v wp > /dev/null || { echo "The PHP runtime needs WP-CLI (wp) on your PATH." >&2; exit 1; }
	run_wp() { wp --path="$site" "$@"; }
	run_script() { bash "$here/$1" --path="$site"; }
else
	run_wp() { wp_env run cli --env-cwd="wp-content/themes/$theme" wp "$@"; }
	run_script() { wp_env run cli --env-cwd="wp-content/themes/$theme" bash "$1"; }
fi

run_wp theme activate "$theme"
run_wp rewrite structure '/%postname%/'
run_script scripts/post-deploy.sh
run_script tests/fixtures.sh

echo "Ready: http://localhost:${WP_ENV_PORT:-8888} (admin / password). Browser checks: SITE_URL=http://localhost:${WP_ENV_PORT:-8888} WP_PASS=password npx playwright test"
