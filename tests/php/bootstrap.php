<?php
/**
 * PHPUnit bootstrap: the constants inc/ files expect, and the files under test
 * (inc/tokens.php, inc/blocks.php, inc/site.php and the design seed rules in scripts/design/lib.php).
 * inc/blocks.php is pure but for anchor(), which needs sanitize_title() and
 * is checked in the browser instead (tests/demo.spec.js, the FAQ link).
 *
 * @package blockstudio-theme
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'STARTER_PATH', dirname( __DIR__, 2 ) );

require dirname( __DIR__, 2 ) . '/vendor/autoload.php';
require STARTER_PATH . '/inc/tokens.php';
require STARTER_PATH . '/inc/blocks.php';
require STARTER_PATH . '/inc/site.php';
require STARTER_PATH . '/scripts/design/lib.php';
