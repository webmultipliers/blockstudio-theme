<?php
/**
 * Starter/search-form: one search form for the whole site.
 *
 * Written out rather than core/search so the search page, the 404 page and
 * every empty list (starter/empty-state) show the same form in the theme's
 * tokens. A plain GET form: it works without JavaScript and keeps the query
 * in the field on the results page.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;
?>
<form useBlockProps role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="starter-search-form flex w-full max-w-content flex-wrap gap-2">
	<label class="sr-only" for="starter-search-field"><?php esc_html_e( 'Search', 'blockstudio-theme' ); ?></label>
	<input id="starter-search-field" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search the site', 'blockstudio-theme' ); ?>" class="min-h-11 min-w-0 flex-1 rounded-md border border-solid border-muted bg-base px-3 text-contrast" />
	<button type="submit" class="wp-element-button"><?php esc_html_e( 'Search', 'blockstudio-theme' ); ?></button>
</form>
