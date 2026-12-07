<?php
/**
 * Constants functions.php and inc/ define at runtime, for analysis only.
 * PHPStan never runs functions.php, so it would not know them otherwise.
 *
 * @package blockstudio-theme
 */

define( 'STARTER_VERSION', '0.0.0' );
define( 'STARTER_PATH', __DIR__ );
define( 'STARTER_URL', 'https://example.test/wp-content/themes/blockstudio-theme' );
define( 'STARTER_NS', 'starter' );
define( 'STARTER_BLOCKSTUDIO_MIN', '0.0.0' );
define( 'BLOCKSTUDIO_VERSION', '0.0.0' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Blockstudio's own constant, stubbed for analysis.
