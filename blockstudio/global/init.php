<?php
/**
 * Marks this folder as a Blockstudio code-snippet folder.
 *
 * Blockstudio enqueues a folder's `global-*` assets only when the folder also
 * holds an `init*.php`. Deleting this "empty" file once removed the main
 * stylesheet and the menu script from every page of a production site, so
 * scripts/check.php fails the build when a folder with global assets has none.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;
