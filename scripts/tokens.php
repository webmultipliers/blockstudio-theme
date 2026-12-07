<?php
/**
 * Write tailwind.css from theme.json. Run after changing a token:
 *
 *     composer tokens
 *
 * scripts/check.php fails when tailwind.css is out of date, so a token
 * change without this step cannot merge. inc/tailwind.php explains why the
 * file is committed.
 *
 * @package blockstudio-theme
 */

// A command-line tool. On a host that deploys the repository, this file is
// reachable over the web too; it must do nothing there.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

// Not loaded by WordPress; inc/tokens.php only needs the guard satisfied.
define( 'ABSPATH', __DIR__ . '/' );
define( 'STARTER_PATH', dirname( __DIR__ ) );
require STARTER_PATH . '/inc/tokens.php';

$css = Starter\Tokens\stylesheet( Starter\Tokens\read( STARTER_PATH . '/theme.json' ) );

file_put_contents( STARTER_PATH . '/tailwind.css', $css );
echo "Wrote tailwind.css\n";
