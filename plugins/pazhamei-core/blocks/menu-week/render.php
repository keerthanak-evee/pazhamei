<?php
/**
 * Front-end output of the pz/menu-week block (/account/meals).
 *
 * Two parts, as in the prototype:
 * - "Choose your meal type": three cards (Vegetarian, Non-vegetarian, Mixed).
 *   The customer's own type is marked and selected first. Picking a card
 *   shows that type's table.
 * - "Weekly menu": a This week / Next week switch and a table of the days.
 *   The table only has the columns that have real data (Domain\MenuWeek::table):
 *   a column nobody has filled in is left out. Days without a published menu
 *   say "Menu coming soon".
 *
 * Everything comes from published menus; the switch and the cards change
 * what is shown without a reload (view.js, store pz/menu-week).
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\MenuWeek;
use Pazhamei\Domain\PackStatus;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\MealSlots;
use Pazhamei\Rest\PortalState;
use Pazhamei\Services\Engine;
use Pazhamei\Services\MenuDisplay;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The weekly menu shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! PortalState::is_customer() ) {
	return;
}

$pz_engine = Engine::live();
$pz_user   = get_current_user_id();
$pz_today  = $pz_engine->today();

// The customer's meal type: current pack first, else their dietary preference.
$pz_mine = '';
foreach ( $pz_engine->stores->subscriptions->for_customer( $pz_user, PackStatus::CURRENT ) as $pz_pack ) {
	$pz_mine = $pz_pack->meal_type;
	break;
}
if ( '' === $pz_mine ) {
	$pz_profile = $pz_engine->stores->profiles->get( $pz_user );
	$pz_mine    = (string) ( $pz_profile['dietary_preference'] ?? '' );
}
$pz_selected = Plans::is_meal_type( $pz_mine ) ? $pz_mine : 'VEG';

// Days the kitchen marked delivered for this customer (a day closed without a mark is not shown as delivered).
$pz_delivered = array();
foreach ( $pz_engine->stores->schedule->for_customer( $pz_user ) as $pz_day ) {
	if ( 'delivered' === $pz_day->status ) {
		$pz_delivered[ $pz_day->service_date ] = true;
	}
}

// This week and next week, published menus only, with meal details (Services\MenuDisplay).
$pz_weeks = MenuDisplay::weeks( $pz_today, $pz_mine );

// The three cards: photo (from the Media Library, by its import key), name and a line about it.
$pz_cards = array(
	'VEG'    => array( 'meal-veg', __( 'Sambar, kootu, poriyal and the grain of the day, with paneer, dal and greens for protein.', 'pazhamei-core' ) ),
	'NONVEG' => array( 'meal-nonveg', __( 'Chicken, fish or egg in place of the vegetarian main, with the same Tamil sides.', 'pazhamei-core' ) ),
	'MIXED'  => array( 'meal-mixed', __( 'A menu of its own, bringing vegetarian and non-vegetarian dishes through the week.', 'pazhamei-core' ) ),
);

/**
 * The Media Library image imported under a key (the theme's pictures), or 0.
 *
 * @param string $key The _pz_media_key value, e.g. 'meal-veg'.
 */
$pz_image_id = static function ( string $key ): int {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_pz_media_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	return $ids ? (int) $ids[0] : 0;
};
?>
<div
	<?php echo get_block_wrapper_attributes( array( 'class' => 'pz-menu-week pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/menu-week"
	<?php echo wp_interactivity_data_wp_context( array( 'week' => 0, 'type' => $pz_selected ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
>
	<section class="pz-menu-week__section" aria-labelledby="pz-menu-choose">
		<h2 id="pz-menu-choose"><?php esc_html_e( 'Choose your meal type', 'pazhamei-core' ); ?></h2>
		<div class="pz-menu-cards" role="group" aria-label="<?php esc_attr_e( 'Meal type', 'pazhamei-core' ); ?>">
			<?php foreach ( $pz_cards as $pz_code => $pz_card ) : ?>
				<?php $pz_card_image = $pz_image_id( $pz_card[0] ); ?>
				<button
					type="button"
					class="pz-menu-card<?php echo $pz_code === $pz_mine ? ' is-mine' : ''; ?>"
					data-type="<?php echo esc_attr( $pz_code ); ?>"
					aria-pressed="<?php echo $pz_code === $pz_selected ? 'true' : 'false'; ?>"
					data-wp-on--click="actions.pickType"
					data-wp-bind--aria-pressed="state.isTypePicked"
				>
					<?php if ( $pz_card_image > 0 ) : ?>
						<?php echo wp_get_attachment_image( $pz_card_image, 'medium_large', false, array( 'class' => 'pz-menu-card__image', 'alt' => '', 'loading' => 'lazy' ) ); ?>
					<?php endif; ?>
					<span class="pz-menu-card__name"><?php echo Icons::diet_mark( $pz_code, 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?> <?php echo esc_html( Plans::MEAL_TYPES[ $pz_code ] ); ?></span>
					<?php if ( $pz_code === $pz_mine ) : ?>
						<span class="pz-menu-card__mine"><?php esc_html_e( 'Your meal type', 'pazhamei-core' ); ?></span>
					<?php endif; ?>
					<span class="pz-menu-card__text"><?php echo esc_html( $pz_card[1] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="pz-menu-week__section" aria-labelledby="pz-menu-weekly">
		<h2 id="pz-menu-weekly"><?php esc_html_e( 'Weekly menu', 'pazhamei-core' ); ?></h2>

		<div class="pz-menu-switch" role="group" aria-label="<?php esc_attr_e( 'Menu week', 'pazhamei-core' ); ?>">
			<?php foreach ( $pz_weeks as $pz_index => $pz_week ) : ?>
				<button
					type="button"
					data-week="<?php echo esc_attr( (string) $pz_index ); ?>"
					aria-pressed="<?php echo 0 === $pz_index ? 'true' : 'false'; ?>"
					data-wp-on--click="actions.pickWeek"
					data-wp-bind--aria-pressed="state.isWeekPicked"
				>
					<?php echo esc_html( $pz_week['label'] ); ?>
					<small><?php echo esc_html( Dates::display( $pz_week['days'][0]['date'] ) . ' – ' . Dates::display( $pz_week['days'][5]['date'] ) . ( '' !== $pz_week['rotation'] ? ' · ' . $pz_week['rotation'] : '' ) ); ?></small>
				</button>
			<?php endforeach; ?>
		</div>

		<?php foreach ( $pz_weeks as $pz_index => $pz_week ) : ?>
			<?php foreach ( Plans::MEAL_TYPES as $pz_code => $pz_type_label ) : ?>
				<?php
				$pz_table = MenuWeek::table( $pz_week['days'], $pz_code );
				$pz_cols  = $pz_table['columns'];
				$pz_span  = 1 + count( MealSlots::ALL ) + count( array_filter( $pz_cols ) ); // Day + five slots + the extras that have data.
				$pz_shown = 0 === $pz_index && $pz_code === $pz_selected;
				?>
				<div
					class="pz-menu-table"
					data-week="<?php echo esc_attr( (string) $pz_index ); ?>"
					data-type="<?php echo esc_attr( $pz_code ); ?>"
					data-wp-bind--hidden="!state.isTableShown"
					<?php echo $pz_shown ? '' : 'hidden'; ?>
				>
					<?php if ( $pz_table['empty'] ) : ?>
						<p class="pz-menu-table__soon">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: meal type, 2: "This week" or "Next week". */
									__( 'Menu coming soon: the %1$s menu for %2$s has not been published yet.', 'pazhamei-core' ),
									strtolower( $pz_type_label ),
									strtolower( $pz_week['label'] )
								)
							);
							?>
						</p>
					<?php else : ?>
						<div class="pz-menu-table__scroll" role="region" tabindex="0" aria-label="<?php echo esc_attr( $pz_type_label . ' · ' . $pz_week['label'] ); ?>">
							<table class="pz-menu-table__grid">
								<caption class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: 1: meal type, 2: "This week" or "Next week". */ __( '%1$s lunches, %2$s', 'pazhamei-core' ), $pz_type_label, strtolower( $pz_week['label'] ) ) ); ?></caption>
								<thead>
									<tr>
										<th scope="col"><?php echo Icons::diet_mark( $pz_code, 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?> <?php esc_html_e( 'Day', 'pazhamei-core' ); ?></th>
										<?php foreach ( MealSlots::ALL as $pz_slot_label ) : ?>
											<th scope="col"><?php echo esc_html( $pz_slot_label ); ?></th>
										<?php endforeach; ?>
										<?php if ( $pz_cols['nutrition'] ) : ?><th scope="col"><?php esc_html_e( 'Nutrition', 'pazhamei-core' ); ?></th><?php endif; ?>
										<?php if ( $pz_cols['contains'] ) : ?><th scope="col"><?php esc_html_e( 'Contains', 'pazhamei-core' ); ?></th><?php endif; ?>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $pz_table['rows'] as $pz_row ) : ?>
										<tr<?php echo $pz_row['isToday'] ? ' class="is-today"' : ''; ?>>
											<th scope="row">
												<?php echo esc_html( $pz_row['weekday'] ); ?> <small><?php echo esc_html( Dates::display( $pz_row['date'] ) ); ?></small>
												<?php echo $pz_row['isToday'] ? '<span class="pz-menu-table__today">' . esc_html__( 'Today', 'pazhamei-core' ) . '</span>' : ''; ?>
												<?php echo isset( $pz_delivered[ $pz_row['date'] ] ) ? '<span class="pz-menu-table__delivered">' . Icons::svg( 'check', 12 ) . ' ' . esc_html__( 'Delivered', 'pazhamei-core' ) . '</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG and escaped text. ?>
											</th>
											<?php if ( ! $pz_row['meals'] ) : ?>
												<td colspan="<?php echo esc_attr( (string) ( $pz_span - 1 ) ); ?>" class="pz-menu-table__none"><?php esc_html_e( 'Menu coming soon', 'pazhamei-core' ); ?></td>
											<?php else : ?>
												<?php foreach ( $pz_row['slots'] as $pz_slot => $pz_meal ) : ?>
													<td class="pz-menu-table__meal" data-label="<?php echo esc_attr( MealSlots::label( $pz_slot ) ); ?>">
														<?php if ( $pz_meal ) : ?>
															<?php echo esc_html( $pz_meal['name'] ); ?>
															<?php if ( '' !== trim( (string) ( $pz_meal['description'] ?? '' ) ) ) : ?>
																<small class="pz-menu-table__about"><?php echo esc_html( $pz_meal['description'] ); ?></small>
															<?php endif; ?>
														<?php else : ?>
															<span aria-label="<?php esc_attr_e( 'Nothing in this slot', 'pazhamei-core' ); ?>">—</span>
														<?php endif; ?>
													</td>
												<?php endforeach; ?>
												<?php if ( $pz_cols['nutrition'] ) : ?>
													<td class="pz-menu-table__nutrition" data-label="<?php esc_attr_e( 'Nutrition', 'pazhamei-core' ); ?>">
														<?php
														$pz_n     = $pz_row['nutrition'];
														$pz_parts = array();
														if ( $pz_n['kcal'] > 0 ) {
															/* translators: %d: kilocalories. */
															$pz_parts[] = sprintf( __( '%d kcal', 'pazhamei-core' ), $pz_n['kcal'] );
														}
														foreach ( array( 'protein' => __( 'protein', 'pazhamei-core' ), 'carbs' => __( 'carbs', 'pazhamei-core' ), 'fat' => __( 'fat', 'pazhamei-core' ), 'fibre' => __( 'fibre', 'pazhamei-core' ) ) as $pz_key => $pz_word ) {
															if ( $pz_n[ $pz_key ] > 0 ) {
																/* translators: 1: grams, 2: nutrient name. */
																$pz_parts[] = sprintf( __( '%1$d g %2$s', 'pazhamei-core' ), $pz_n[ $pz_key ], $pz_word );
															}
														}
														echo esc_html( $pz_parts ? implode( ' · ', $pz_parts ) : '—' );
														?>
													</td>
												<?php endif; ?>
												<?php if ( $pz_cols['contains'] ) : ?>
													<td class="pz-menu-table__contains" data-label="<?php esc_attr_e( 'Contains', 'pazhamei-core' ); ?>">
														<?php if ( $pz_row['contains'] ) : ?>
															<?php foreach ( $pz_row['contains'] as $pz_tag ) : ?>
																<span class="pz-menu-tag"><?php echo esc_html( $pz_tag ); ?></span>
															<?php endforeach; ?>
														<?php else : ?>
															<?php esc_html_e( 'None listed', 'pazhamei-core' ); ?>
														<?php endif; ?>
													</td>
												<?php endif; ?>
											<?php endif; ?>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		<?php endforeach; ?>
		<p class="pz-menu-week__note"><?php esc_html_e( '“Contains” lists common allergens in the day’s dishes, for information. Tell us about your allergies in your profile so the kitchen knows. Changes for a day close at 8 pm the evening before.', 'pazhamei-core' ); ?></p>
	</section>
</div>
