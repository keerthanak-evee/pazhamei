<?php
/**
 * Front-end output of the pz/kitchen-allergies block (/kitchen/allergens).
 *
 * The lunches for today or the next service day (?day=today|next) whose
 * customer has allergies or special instructions (Services\KitchenService,
 * Domain\AllergyList): customer, area, meal type, each allergy with its
 * severity, and the instructions. Severe allergies are highlighted. Sorted
 * by meal type, then name. "Print" gives a clean A4 list.
 *
 * The kitchen handles allergies itself; this only shows what customers
 * entered in their profile (owner decision, Phase 7).
 *
 * Only kitchen staff and admins (pz_view_kitchen) see anything.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\AllergyList;
use Pazhamei\Domain\Dates;
use Pazhamei\Services\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() || ! current_user_can( 'pz_view_kitchen' ) ) {
	return;
}

$pz_engine = Engine::live();
$pz_today  = $pz_engine->today();
$pz_next   = $pz_engine->calendar()->next_service_day_after( $pz_today );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which day to show.
$pz_key    = isset( $_GET['day'] ) && 'next' === sanitize_key( wp_unslash( (string) $_GET['day'] ) ) ? 'next' : 'today';
$pz_date   = 'next' === $pz_key ? $pz_next : $pz_today;
$pz_rows   = $pz_engine->kitchen()->allergies( $pz_date );
$pz_counts = $pz_engine->kitchen()->counts( $pz_date );
$pz_severe = count( array_filter( array_column( $pz_rows, 'severe' ) ) );
$pz_here   = get_permalink();

$pz_tabs = array(
	'today' => __( 'Today', 'pazhamei-core' ) . ' · ' . Dates::weekday_name( $pz_today ) . ' ' . Dates::display( $pz_today ),
	'next'  => ( Dates::add_days( $pz_today, 1 ) === $pz_next ? __( 'Tomorrow', 'pazhamei-core' ) : wp_date( 'l', strtotime( $pz_next . ' 12:00:00' ) ) ) . ' · ' . Dates::weekday_name( $pz_next ) . ' ' . Dates::display( $pz_next ),
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-allergies pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<div class="pz-allergies__bar">
		<nav class="pz-allergies__days" aria-label="<?php esc_attr_e( 'Day', 'pazhamei-core' ); ?>">
			<?php foreach ( $pz_tabs as $pz_tab => $pz_label ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'day', $pz_tab, $pz_here ) ); ?>"<?php echo $pz_tab === $pz_key ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $pz_label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<button type="button" class="pz-allergies__print" data-pz-print hidden><?php esc_html_e( 'Print', 'pazhamei-core' ); ?></button>
	</div>

	<h2 class="pz-allergies__title">
		<?php
		echo esc_html(
			sprintf(
				/* translators: %s: the date, e.g. "Tue 8 Dec 2026". */
				__( 'Allergies and instructions for %s', 'pazhamei-core' ),
				Dates::weekday_name( $pz_date ) . ' ' . Dates::display( $pz_date )
			)
		);
		?>
	</h2>
	<p class="pz-allergies__summary">
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: lunches listed, 2: severe ones, 3: total lunches, 4: "confirmed" or "provisional". */
				__( '%1$d of %3$d lunches (%4$s) · %2$d with a severe allergy', 'pazhamei-core' ),
				count( $pz_rows ),
				$pz_severe,
				$pz_counts['total'],
				$pz_counts['confirmed'] ? __( 'confirmed', 'pazhamei-core' ) : __( 'provisional until the 20:00 lock', 'pazhamei-core' )
			)
		);
		?>
	</p>

	<?php if ( ! $pz_rows ) : ?>
		<p class="pz-allergies__none"><?php esc_html_e( 'No customer on this day has entered allergies or special instructions.', 'pazhamei-core' ); ?></p>
	<?php else : ?>
		<div class="pz-allergies__scroll" role="region" tabindex="0" aria-label="<?php esc_attr_e( 'Allergy list', 'pazhamei-core' ); ?>">
			<table class="pz-allergies__table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Customer', 'pazhamei-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Area', 'pazhamei-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Meal type', 'pazhamei-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Allergies', 'pazhamei-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Special instructions', 'pazhamei-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $pz_rows as $pz_row ) : ?>
						<tr<?php echo $pz_row['severe'] ? ' class="is-severe"' : ''; ?>>
							<th scope="row">
								<?php echo esc_html( $pz_row['name'] ); ?>
								<?php if ( $pz_row['severe'] ) : ?>
									<span class="pz-allergies__flag"><?php esc_html_e( 'Severe', 'pazhamei-core' ); ?></span>
								<?php endif; ?>
							</th>
							<td data-label="<?php esc_attr_e( 'Area', 'pazhamei-core' ); ?>"><?php echo esc_html( '' !== $pz_row['area'] ? $pz_row['area'] : '—' ); ?></td>
							<td data-label="<?php esc_attr_e( 'Meal type', 'pazhamei-core' ); ?>"><?php echo esc_html( $pz_row['meal_type_label'] ); ?></td>
							<td data-label="<?php esc_attr_e( 'Allergies', 'pazhamei-core' ); ?>">
								<?php if ( $pz_row['allergens'] ) : ?>
									<ul class="pz-allergies__list">
										<?php foreach ( $pz_row['allergens'] as $pz_allergen ) : ?>
											<li class="is-<?php echo esc_attr( sanitize_html_class( $pz_allergen['severity'] ) ); ?>">
												<?php echo esc_html( $pz_allergen['name'] ); ?>
												<?php if ( '' !== $pz_allergen['severity'] ) : ?>
													<span>(<?php echo esc_html( AllergyList::severity_label( $pz_allergen['severity'] ) ); ?>)</span>
												<?php endif; ?>
											</li>
										<?php endforeach; ?>
									</ul>
								<?php else : ?>
									—
								<?php endif; ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Instructions', 'pazhamei-core' ); ?>"><?php echo '' !== $pz_row['instructions'] ? nl2br( esc_html( $pz_row['instructions'] ) ) : '—'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped, then line breaks added. ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
	<p class="pz-allergies__note"><?php esc_html_e( 'As entered by customers in their profile. After the 20:00 lock the list is frozen for that day.', 'pazhamei-core' ); ?></p>
</div>
