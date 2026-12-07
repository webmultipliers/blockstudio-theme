<?php
/**
 * PHPUnit bootstrap: the constants inc/ files expect, and the files under test.
 *
 * @package blockstudio-theme
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'STARTER_PATH', dirname( __DIR__, 2 ) );

require dirname( __DIR__, 2 ) . '/vendor/autoload.php';
require STARTER_PATH . '/inc/tokens.php';
