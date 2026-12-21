<?php
/**
 * Dashboard part: "Upcoming lunches", the next three service days.
 *
 * One card per day: date, status chip, and a row per meal type with the
 * sample picture (one for Veg, one for Non-Veg), the main dish and
 * "2 Veg · ~680 kcal". A day whose menu is not published yet says "Menu
 * coming soon". Clicking a card opens the five-dish popup (dialogs.php).
 *
 * Variables from render.php: $pz_home, $pz_assets.
 *
 * @package Pazhamei
 */

use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $pz_home['upcoming'] ) {
	return;
}
?>
<section class="pz-dash__upcoming" aria-labelledby="pz-dash-upcoming">
	<div class="pz-dash__upcoming-head">
		<div>
			<h2 id="pz-dash-upcoming"><?php esc_html_e( 'Upcoming lunches', 'pazhamei-core' ); ?></h2>
			<?php if ( '' !== $pz_home['menuWeek'] ) : ?>
				<p><?php echo esc_html( $pz_home['menuWeek'] ); ?> · <?php esc_html_e( 'Estimated kcal per box', 'pazhamei-core' ); ?></p>
			<?php endif; ?>
		</div>
		<a class="pz-dash__link" href="<?php echo esc_url( home_url( '/account/calendar/' ) ); ?>"><?php echo Icons::svg( 'calendar-days', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Full calendar', 'pazhamei-core' ); ?></a>
	</div>

	<ul class="pz-dash__days">
		<?php foreach ( $pz_home['upcoming'] as $pz_day ) : ?>
			<?php $pz_slug = sanitize_title( $pz_day['status'] ); ?>
			<li class="pz-dash__day pz-dash__day--<?php echo esc_attr( $pz_slug ); ?>">
				<?php if ( $pz_day['menuReady'] ) : ?>
					<button type="button" class="pz-dash__day-open" data-wp-on--click="actions.openMeals" data-pz-dialog="pz-meals-<?php echo esc_attr( $pz_day['date'] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: date */ __( 'See the meals for %s', 'pazhamei-core' ), $pz_day['short'] ) ); ?>"></button>
				<?php endif; ?>
				<p class="pz-dash__day-head">
					<strong><?php echo esc_html( $pz_day['short'] ); ?></strong>
					<span class="pz-dash__state pz-dash__state--<?php echo esc_attr( $pz_slug ); ?>"><?php echo esc_html( $pz_day['chip'] ); ?></span>
				</p>
				<?php if ( ! $pz_day['rows'] ) : ?>
					<p class="pz-dash__day-empty"><?php echo esc_html( 'paused' === $pz_day['status'] ? __( 'No lunch while paused', 'pazhamei-core' ) : __( 'No lunch scheduled', 'pazhamei-core' ) ); ?></p>
				<?php endif; ?>
				<?php foreach ( $pz_day['rows'] as $pz_row ) : ?>
					<div class="pz-dash__row">
						<img src="<?php echo esc_url( $pz_assets . ( 'nonveg' === $pz_row['image'] ? 'thumb-nonveg.webp' : 'thumb-veg.webp' ) ); ?>" alt="" width="68" height="48" loading="lazy" decoding="async">
						<span class="pz-dash__row-text">
							<?php if ( $pz_row['ready'] ) : ?>
								<strong><?php echo esc_html( $pz_row['dish'] ); ?></strong>
							<?php else : ?>
								<strong class="pz-dash__soon"><?php esc_html_e( 'Menu coming soon', 'pazhamei-core' ); ?></strong>
							<?php endif; ?>
							<small>
								<?php echo Icons::diet_mark( $pz_row['type'], 13 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
								<span><?php echo esc_html( $pz_row['count'] . ' ' . $pz_row['label'] ); ?></span>
								<?php if ( $pz_row['ready'] && $pz_row['kcal'] > 0 ) : ?><span>· ~<?php echo esc_html( (string) $pz_row['kcal'] ); ?> kcal</span><?php endif; ?>
							</small>
						</span>
					</div>
				<?php endforeach; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<p class="pz-dash__foot">
		<span><?php echo Icons::svg( 'truck', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( sprintf( /* translators: %s: delivery window, e.g. "by 11:30 AM" */ __( 'Delivered %s, Monday to Saturday', 'pazhamei-core' ), $pz_home['window'] ) ); ?></span>
		<span><?php esc_html_e( 'Tap a day to explore all five dishes.', 'pazhamei-core' ); ?></span>
	</p>
</section>
