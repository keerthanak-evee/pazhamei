<?php
/**
 * Front-end output of the pz/kitchen-counts block (/kitchen).
 *
 * Two panels, today and the next service day ("Tomorrow", or "Monday" on a
 * Saturday), each with big Veg / Non-Veg / Mixed counts and the total
 * (Services\KitchenService). The next day is "Provisional" until its 20:00
 * lock has run, then "Confirmed". Skipped and paused days are shown small,
 * for reference. A link opens that day's allergy list.
 *
 * Only kitchen staff and admins (pz_view_kitchen) see anything; the portal
 * guard already keeps everyone else off /kitchen.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\Plans;
use Pazhamei\Services\Engine;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() || ! current_user_can( 'pz_view_kitchen' ) ) {
	return;
}

$pz_engine  = Engine::live();
$pz_kitchen = $pz_engine->kitchen();
$pz_today   = $pz_engine->today();
$pz_next    = $pz_engine->calendar()->next_service_day_after( $pz_today );
$pz_list    = home_url( '/kitchen/allergens/' );

$pz_days = array(
	array(
		'key'   => 'today',
		'title' => __( 'Today', 'pazhamei-core' ),
		'date'  => $pz_today,
	),
	array(
		'key'   => 'next',
		'title' => Dates::add_days( $pz_today, 1 ) === $pz_next ? __( 'Tomorrow', 'pazhamei-core' ) : wp_date( 'l', strtotime( $pz_next . ' 12:00:00' ) ),
		'date'  => $pz_next,
	),
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-kitchen pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<p class="pz-kitchen__intro"><?php esc_html_e( 'Lunches to cook, by meal type. Skipped and paused days are already left out.', 'pazhamei-core' ); ?></p>
	<div class="pz-kitchen__days">
		<?php foreach ( $pz_days as $pz_day ) : ?>
			<?php
			$pz_counts    = $pz_kitchen->counts( $pz_day['date'] );
			$pz_allergies = count( $pz_kitchen->allergies( $pz_day['date'] ) );
			$pz_closed    = ! $pz_engine->calendar()->is_service_day( $pz_day['date'] );
			$pz_locks_at  = $pz_engine->cutoff()->locks_at( $pz_day['date'] );
			?>
			<section class="pz-kitchen-day<?php echo $pz_counts['confirmed'] ? ' is-confirmed' : ' is-provisional'; ?>" aria-labelledby="pz-kitchen-<?php echo esc_attr( $pz_day['key'] ); ?>">
				<header class="pz-kitchen-day__head">
					<h2 id="pz-kitchen-<?php echo esc_attr( $pz_day['key'] ); ?>">
						<?php echo esc_html( $pz_day['title'] ); ?>
						<small><?php echo esc_html( Dates::weekday_name( $pz_day['date'] ) . ' ' . Dates::display( $pz_day['date'] ) ); ?></small>
					</h2>
					<?php if ( $pz_closed ) : ?>
						<span class="pz-kitchen-badge"><?php esc_html_e( 'No service', 'pazhamei-core' ); ?></span>
					<?php elseif ( $pz_counts['confirmed'] ) : ?>
						<span class="pz-kitchen-badge is-confirmed"><?php esc_html_e( 'Confirmed', 'pazhamei-core' ); ?></span>
					<?php else : ?>
						<span class="pz-kitchen-badge is-provisional"><?php esc_html_e( 'Provisional', 'pazhamei-core' ); ?></span>
					<?php endif; ?>
				</header>

				<?php if ( ! $pz_counts['confirmed'] && ! $pz_closed ) : ?>
					<p class="pz-kitchen-day__note">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: when the day locks, e.g. "8:00 pm, Sun 13 Dec 2026". */
								__( 'Customers can still skip or pause until %s. The numbers are final after the lock.', 'pazhamei-core' ),
								wp_date( 'g:i a', $pz_locks_at->getTimestamp() ) . ', ' . Dates::weekday_name( Dates::date_of( $pz_locks_at ) ) . ' ' . Dates::display( Dates::date_of( $pz_locks_at ) )
							)
						);
						?>
					</p>
				<?php endif; ?>

				<dl class="pz-kitchen-counts">
					<?php foreach ( Plans::MEAL_TYPES as $pz_code => $pz_label ) : ?>
						<div class="pz-kitchen-counts__item is-<?php echo esc_attr( strtolower( $pz_code ) ); ?>">
							<dt><?php echo Icons::diet_mark( $pz_code, 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?> <?php echo esc_html( $pz_label ); ?></dt>
							<dd><?php echo esc_html( number_format_i18n( $pz_counts['types'][ $pz_code ] ) ); ?></dd>
						</div>
					<?php endforeach; ?>
					<div class="pz-kitchen-counts__item is-total">
						<dt><?php esc_html_e( 'Total', 'pazhamei-core' ); ?></dt>
						<dd><?php echo esc_html( number_format_i18n( $pz_counts['total'] ) ); ?></dd>
					</div>
				</dl>

				<p class="pz-kitchen-day__small">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: skipped days, 2: paused days. */
							__( 'Not cooked: %1$d skipped, %2$d paused.', 'pazhamei-core' ),
							$pz_counts['skipped'],
							$pz_counts['paused']
						)
					);
					?>
				</p>
				<p class="pz-kitchen-day__allergies<?php echo $pz_allergies ? ' has-alerts' : ''; ?>">
					<a href="<?php echo esc_url( add_query_arg( 'day', $pz_day['key'], $pz_list ) ); ?>">
						<?php
						echo esc_html(
							$pz_allergies
								/* translators: %d: number of lunches. */
								? sprintf( _n( '%d lunch with allergies or instructions', '%d lunches with allergies or instructions', $pz_allergies, 'pazhamei-core' ), $pz_allergies )
								: __( 'No allergies or instructions', 'pazhamei-core' )
						);
						echo ' ' . Icons::svg( 'arrow-right', 12 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG.
						?>
					</a>
				</p>
			</section>
		<?php endforeach; ?>
	</div>
</div>
