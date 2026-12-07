<?php
/**
 * Router for PHP's built-in server in CI and local checks:
 *
 *     php -S 127.0.0.1:8080 -t /path/to/wordpress tests/router.php
 *
 * Serves files that exist and sends everything else to WordPress, as a
 * real web server's rewrite does. Without it the built-in server answers
 * /favicon.ico and other missing files itself with a bare 404, which
 * WordPress would have handled (the site icon, or its default).
 *
 * @package blockstudio-theme
 */

// Only PHP's built-in server runs it; anywhere else it does nothing.
if ( 'cli-server' !== PHP_SAPI ) {
	exit;
}

$starter_root = rtrim( (string) $_SERVER['DOCUMENT_ROOT'], '/' );
$starter_path = (string) parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH );

if ( is_file( $starter_root . $starter_path ) || is_file( $starter_root . rtrim( $starter_path, '/' ) . '/index.php' ) ) {
	return false;
}

$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $starter_root . '/index.php';
require $starter_root . '/index.php';
