<?php
/**
 * Archives: which template each kind of list gets, and the lookups their
 * introductions need.
 *
 * Every kind of archive is a different visit, and the difference shows most
 * in the description area at the top:
 *
 * - an author is a person: avatar, biography, website, how long and how
 *   much they have written (templates/author, starter/author-intro);
 * - a hierarchical term (categories, any taxonomy with parents) is a place
 *   in a tree: the way up, and the way down or sideways
 *   (templates/term-hierarchical, starter/category-intro);
 * - a flat term (tags, any taxonomy without parents) is a thread through
 *   the posts: its neighbours are the terms that appear beside it
 *   (templates/term-flat, starter/tag-intro);
 * - a date is a point in time: the period in words, the way up from day to
 *   month to year, and the periods before and after that have posts
 *   (templates/date, starter/date-intro).
 *
 * `author` and `date` are WordPress's own hierarchy slugs. Terms are routed
 * here by whether their taxonomy is hierarchical, so a custom taxonomy gets
 * the right one with no template of its own; a `category-{slug}`,
 * `tag-{slug}` or `taxonomy-{tax}` template still wins when a site adds one.
 * Post formats are left on `archive`. The list below every introduction
 * stays one part, parts/post-list.
 *
 * The lookups are bounded and cached: one small query per answer, kept in
 * the object cache until a post or term changes.
 *
 * @package blockstudio-theme
 */

namespace Starter\Archives;

use WP_Query;
use WP_Term;

defined( 'ABSPATH' ) || exit;

/** Object cache group for archive lookups. */
const CACHE_GROUP = 'starter_archives';

/** How many of a flat term's latest posts are read to find its neighbours. */
const RELATED_SAMPLE = 50;

/**
 * Hook in.
 */
function bootstrap(): void {
	add_filter( 'category_template_hierarchy', __NAMESPACE__ . '\\term_templates' );
	add_filter( 'tag_template_hierarchy', __NAMESPACE__ . '\\term_templates' );
	add_filter( 'taxonomy_template_hierarchy', __NAMESPACE__ . '\\term_templates' );
}

/**
 * Add `term-hierarchical` or `term-flat` after the term's own templates.
 *
 * WordPress tries the list in order and, for a block theme, looks each slug
 * up among the block templates, so this comes after `category-{slug}`,
 * `category` and the like, and before the `archive` fallback.
 *
 * @param array<mixed> $templates Template file names, most specific first.
 * @return array<mixed>
 */
function term_templates( array $templates ): array {
	$term = get_queried_object();

	// Post formats are a kind of post, not a topic: they stay on `archive`.
	if ( ! $term instanceof WP_Term || 'post_format' === $term->taxonomy ) {
		return $templates;
	}

	$templates[] = is_taxonomy_hierarchical( $term->taxonomy ) ? 'term-hierarchical.php' : 'term-flat.php';

	return $templates;
}

/**
 * A cache key that changes whenever posts or terms do.
 *
 * @param string $name What is cached.
 */
function cache_key( string $name ): string {
	return $name . ':' . wp_cache_get_last_changed( 'posts' ) . ':' . wp_cache_get_last_changed( 'terms' );
}

/**
 * Published post IDs for a query, cached.
 *
 * @param string       $name Cache key name.
 * @param array<mixed> $args WP_Query arguments; bounded by the caller.
 * @return list<int>
 */
function post_ids( string $name, array $args ): array {
	$key    = cache_key( $name );
	$cached = wp_cache_get( $key, CACHE_GROUP );

	if ( is_array( $cached ) ) {
		return int_list( $cached );
	}

	$query = new WP_Query(
		array_merge(
			[
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			],
			$args
		)
	);

	$ids = int_list( $query->posts );
	wp_cache_set( $key, $ids, CACHE_GROUP, DAY_IN_SECONDS );

	return $ids;
}

/**
 * When an author's first published post went out, as a Unix timestamp, or 0.
 *
 * @param int $user_id Author.
 */
function first_post_time( int $user_id ): int {
	$ids = post_ids(
		'first:' . $user_id,
		[
			'author'         => $user_id,
			'orderby'        => 'date',
			'order'          => 'ASC',
			'posts_per_page' => 1,
		]
	);

	return $ids ? (int) get_post_time( 'U', true, $ids[0] ) : 0;
}

/**
 * Terms of the same taxonomy that appear most often on a flat term's latest
 * posts: "often tagged with". Reads the newest RELATED_SAMPLE posts, so the
 * cost does not grow with the archive.
 *
 * @param WP_Term $term  The term being viewed.
 * @param int     $limit Most terms to return.
 * @return list<WP_Term>
 */
function related_terms( WP_Term $term, int $limit = 8 ): array {
	$key    = cache_key( 'related:' . $term->term_id . ':' . $limit );
	$cached = wp_cache_get( $key, CACHE_GROUP );

	if ( ! is_array( $cached ) ) {
		$cached = [];
		$ids    = post_ids(
			'tagged:' . $term->term_id,
			[
				'posts_per_page' => RELATED_SAMPLE,
				'post_type'      => 'any',
				// A taxonomy query is the indexed way to list a term's posts.
				'tax_query'      => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- bounded, cached, see above.
					[
						'taxonomy' => $term->taxonomy,
						'terms'    => [ $term->term_id ],
					],
				],
			]
		);

		if ( $ids ) {
			$found = wp_get_object_terms( $ids, $term->taxonomy, [ 'fields' => 'all_with_object_id' ] );
			$score = [];

			foreach ( is_array( $found ) ? $found : [] as $other ) {
				if ( $other->term_id !== $term->term_id ) {
					$score[ $other->term_id ] = ( $score[ $other->term_id ] ?? 0 ) + 1;
				}
			}

			arsort( $score );
			$cached = array_slice( array_keys( $score ), 0, $limit );
		}

		wp_cache_set( $key, $cached, CACHE_GROUP, DAY_IN_SECONDS );
	}

	$terms = [];

	foreach ( int_list( $cached ) as $id ) {
		$other = get_term( $id, $term->taxonomy );

		if ( $other instanceof WP_Term ) {
			$terms[] = $other;
		}
	}

	return $terms;
}

/**
 * The period a date archive shows, from the request.
 *
 * @return array{year: int, month: int, day: int} Month and day are 0 when
 *         the period is wider.
 */
function current_period(): array {
	$year  = query_int( 'year' );
	$month = query_int( 'monthnum' );
	$day   = query_int( 'day' );
	$m     = (string) query_int( 'm' );

	// `?m=202506` is the plain-permalink form of the same archive.
	if ( ! $year && preg_match( '/^(\d{4})(\d{2})?(\d{2})?/', $m, $parts ) ) {
		$year  = (int) $parts[1];
		$month = (int) ( $parts[2] ?? 0 );
		$day   = (int) ( $parts[3] ?? 0 );
	}

	return [
		'year'  => $year,
		'month' => $day || $month ? $month : 0,
		'day'   => $month ? $day : 0,
	];
}

/**
 * The nearest period of the same size, before or after this one, that has a
 * published post: skips empty months and years.
 *
 * @param array{year: int, month: int, day: int} $period The current period.
 * @param bool                                   $newer  True for the next one, false for the previous.
 * @return array{year: int, month: int, day: int}|null
 */
function adjacent_period( array $period, bool $newer ): ?array {
	$edge = array_filter( $period );
	$ids  = post_ids(
		'adjacent:' . implode( '-', $period ) . ':' . ( $newer ? 'next' : 'prev' ),
		[
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => $newer ? 'ASC' : 'DESC',
			'date_query'     => [
				[
					// A partial date in `after` means the end of that period,
					// in `before` its start (WP_Date_Query::build_mysql_datetime()).
					( $newer ? 'after' : 'before' ) => $edge,
					'inclusive'                     => false,
				],
			],
		]
	);

	if ( ! $ids ) {
		return null;
	}

	// The local date, as stored: date archives are in the site's time zone.
	$date = array_map( 'intval', explode( '-', substr( get_post_field( 'post_date', $ids[0], 'raw' ), 0, 10 ) ) );

	return [
		'year'  => $date[0],
		'month' => $period['month'] ? ( $date[1] ?? 0 ) : 0,
		'day'   => $period['day'] ? ( $date[2] ?? 0 ) : 0,
	];
}

/**
 * Months of a year that have published posts, in order. Walks from one
 * month with posts to the next, so an empty year costs one query.
 *
 * @param int $year Year.
 * @return list<int>
 */
function months_with_posts( int $year ): array {
	$months = [];
	$cursor = [
		'year'  => $year - 1,
		'month' => 12,
		'day'   => 0,
	];

	for ( $i = 0; $i < 12; $i++ ) {
		$next = adjacent_period( $cursor, true );

		if ( null === $next || $next['year'] !== $year ) {
			break;
		}

		$months[] = $next['month'];
		$cursor   = $next;
	}

	return $months;
}

/**
 * A period's archive link.
 *
 * @param array{year: int, month: int, day: int} $period Period.
 */
function period_link( array $period ): string {
	if ( $period['day'] ) {
		return (string) get_day_link( $period['year'], $period['month'], $period['day'] );
	}

	return $period['month'] ? (string) get_month_link( $period['year'], $period['month'] ) : (string) get_year_link( $period['year'] );
}

/**
 * A period in words, in the site's language: "2025", "June 2025",
 * "June 15, 2025".
 *
 * @param array{year: int, month: int, day: int} $period Period.
 */
function period_label( array $period ): string {
	$time = gmmktime( 0, 0, 0, max( 1, $period['month'] ), max( 1, $period['day'] ), $period['year'] );
	$utc  = new \DateTimeZone( 'UTC' );

	if ( false === $time ) {
		return '';
	}

	if ( $period['day'] ) {
		return (string) wp_date( _x( 'F j, Y', 'daily archives date format', 'blockstudio-theme' ), $time, $utc );
	}

	if ( $period['month'] ) {
		return (string) wp_date( _x( 'F Y', 'monthly archives date format', 'blockstudio-theme' ), $time, $utc );
	}

	return (string) wp_date( _x( 'Y', 'yearly archives date format', 'blockstudio-theme' ), $time, $utc );
}

/**
 * A term's archive URL, or an empty string when it has none.
 *
 * @param WP_Term $term Term.
 */
function term_url( WP_Term $term ): string {
	$url = get_term_link( $term );

	return is_string( $url ) ? $url : '';
}

/**
 * A taxonomy's singular name ("Category", "Tag"), or an empty string.
 *
 * @param string $taxonomy Taxonomy name.
 */
function taxonomy_label( string $taxonomy ): string {
	$object = get_taxonomy( $taxonomy );
	$label  = $object ? $object->labels->singular_name : '';

	return is_string( $label ) ? $label : '';
}

/**
 * A whole-number query variable, or 0.
 *
 * @param string $name Query variable.
 */
function query_int( string $name ): int {
	$value = get_query_var( $name );

	return is_numeric( $value ) ? (int) $value : 0;
}

/**
 * The whole numbers in a list: post IDs from a query or the cache.
 *
 * @param mixed $values Values.
 * @return list<int>
 */
function int_list( mixed $values ): array {
	$ints = [];

	foreach ( is_array( $values ) ? $values : [] as $value ) {
		if ( is_numeric( $value ) ) {
			$ints[] = (int) $value;
		} elseif ( $value instanceof \WP_Post ) {
			$ints[] = $value->ID;
		}
	}

	return $ints;
}
