<?php
/**
 * Starter/date-intro: a point in time.
 *
 * The period in words, in the site's language and date formats, and how
 * many posts it holds. Then the way around in time: up from a day to its
 * month and from a month to its year; across to the nearest earlier and
 * later period that has posts, skipping empty ones; and on a year, the
 * months that have posts. Each answer is one bounded, cached query
 * (Starter\Archives).
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_date = \Starter\Archives\current_period();

if ( ! $starter_date['year'] ) {
	return;
}

$starter_date_query = $GLOBALS['wp_query'] ?? null;
$starter_date_count = $starter_date_query instanceof WP_Query ? (int) $starter_date_query->found_posts : 0;
$starter_date_prev  = \Starter\Archives\adjacent_period( $starter_date, false );
$starter_date_next  = \Starter\Archives\adjacent_period( $starter_date, true );
$starter_date_up    = null;
$starter_date_label = \Starter\Archives\period_label( $starter_date );

if ( $starter_date['day'] ) {
	$starter_date_up = array_merge( $starter_date, [ 'day' => 0 ] );
	/* translators: %s: a date. */
	$starter_date_title = sprintf( _x( 'Posts from %s', 'daily archive title', 'blockstudio-theme' ), $starter_date_label );
} elseif ( $starter_date['month'] ) {
	$starter_date_up = array_merge( $starter_date, [ 'month' => 0 ] );
	/* translators: %s: a month and year. */
	$starter_date_title = sprintf( _x( 'Posts from %s', 'monthly archive title', 'blockstudio-theme' ), $starter_date_label );
} else {
	/* translators: %s: a year. */
	$starter_date_title = sprintf( _x( 'Posts from %s', 'yearly archive title', 'blockstudio-theme' ), $starter_date_label );
}

$starter_date_months = $starter_date['month'] ? [] : \Starter\Archives\months_with_posts( $starter_date['year'] );
?>
<header useBlockProps class="starter-date-intro flex flex-col gap-2">
	<p class="m-0 text-small font-semibold uppercase tracking-wide text-muted"><?php echo esc_html_x( 'Archive', 'date archive label', 'blockstudio-theme' ); ?></p>
	<h1 class="m-0"><?php echo esc_html( $starter_date_title ); ?></h1>
	<?php if ( $starter_date_count ) : ?>
		<p class="m-0 text-large text-muted">
			<?php
			/* translators: %s: number of posts. */
			echo esc_html( sprintf( _n( '%s post', '%s posts', $starter_date_count, 'blockstudio-theme' ), number_format_i18n( $starter_date_count ) ) );
			?>
		</p>
	<?php endif; ?>
	<?php if ( $starter_date_months ) : ?>
		<nav class="starter-date-months mt-s" aria-label="<?php echo esc_attr_x( 'Months', 'months of a yearly archive', 'blockstudio-theme' ); ?>">
			<ul class="m-0 flex list-none flex-wrap gap-2 p-0">
				<?php foreach ( $starter_date_months as $starter_date_month ) : ?>
					<?php
					$starter_date_month_period = [
						'year'  => $starter_date['year'],
						'month' => $starter_date_month,
						'day'   => 0,
					];
					?>
					<li><a class="inline-block rounded-full border border-solid border-line px-3 py-1 text-small no-underline hover:border-contrast" href="<?php echo esc_url( \Starter\Archives\period_link( $starter_date_month_period ) ); ?>"><?php echo esc_html( \Starter\Archives\period_label( $starter_date_month_period ) ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
	<?php if ( $starter_date_prev || $starter_date_next || $starter_date_up ) : ?>
		<nav class="starter-date-nav mt-s flex flex-wrap gap-x-m gap-y-2 text-small" aria-label="<?php echo esc_attr_x( 'Other dates', 'date archive navigation', 'blockstudio-theme' ); ?>">
			<?php if ( $starter_date_prev ) : ?>
				<a href="<?php echo esc_url( \Starter\Archives\period_link( $starter_date_prev ) ); ?>" rel="prev"><span aria-hidden="true">← </span><?php echo esc_html( \Starter\Archives\period_label( $starter_date_prev ) ); ?></a>
			<?php endif; ?>
			<?php if ( $starter_date_up ) : ?>
				<a href="<?php echo esc_url( \Starter\Archives\period_link( $starter_date_up ) ); ?>">
					<?php
					/* translators: %s: the wider period, a month and year or a year. */
					echo esc_html( sprintf( __( 'All of %s', 'blockstudio-theme' ), \Starter\Archives\period_label( $starter_date_up ) ) );
					?>
				</a>
			<?php endif; ?>
			<?php if ( $starter_date_next ) : ?>
				<a href="<?php echo esc_url( \Starter\Archives\period_link( $starter_date_next ) ); ?>" rel="next"><?php echo esc_html( \Starter\Archives\period_label( $starter_date_next ) ); ?><span aria-hidden="true"> →</span></a>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
</header>
