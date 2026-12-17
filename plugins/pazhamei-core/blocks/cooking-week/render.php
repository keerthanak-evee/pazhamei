<?php
/**
 * Front-end output of the pz/cooking-week block ("What's cooking at Pazhamei?").
 *
 * - A published menu this week (or next week): one card per service day with
 *   the dishes of the chosen meal type and the day's calories, protein,
 *   carbs and fat (Services\MenuDisplay, Domain\MenuWeek; published menus only).
 * - No published menu: the cards saved inside the block (staple of the day,
 *   photo) and "Menu coming soon".
 * - Always: "View this week's menu" → /account/meals for a signed-in customer,
 *   the menu on /plans for everyone else (visitors can't open /account).
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\MenuWeek;
use Pazhamei\Domain\Plans;
use Pazhamei\Services\Engine;
use Pazhamei\Services\MenuDisplay;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_type = Plans::is_meal_type( (string) ( $attributes['mealType'] ?? '' ) ) ? (string) $attributes['mealType'] : 'VEG';
$pz_rows = array();
foreach ( MenuDisplay::weeks( Engine::live()->today() ) as $pz_week ) {
	$pz_table = MenuWeek::table( $pz_week['days'], $pz_type );
	if ( ! $pz_table['empty'] ) {
		$pz_rows = $pz_table['rows'];
		break;
	}
}

$pz_link = current_user_can( 'pz_customer' ) ? home_url( '/account/meals/' ) : home_url( '/plans/#menu' );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-cooking-week' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<?php if ( $pz_rows ) : ?>
		<p class="pz-cooking-week__type">
			<?php echo Icons::diet_mark( $pz_type, 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
			<?php
			/* translators: %s: meal type, e.g. "Vegetarian". */
			echo esc_html( sprintf( __( '%s menu', 'pazhamei-core' ), Plans::MEAL_TYPES[ $pz_type ] ) );
			?>
		</p>
		<ul class="pz-cooking-week__days pz-day-grid">
			<?php foreach ( $pz_rows as $pz_row ) : ?>
				<li class="pz-day-card pz-cooking-week__day">
					<p class="pz-cooking-week__weekday"><?php echo esc_html( (string) $pz_row['weekday'] ); ?></p>
					<?php if ( ! $pz_row['meals'] ) : ?>
						<p class="pz-cooking-week__soon"><?php esc_html_e( 'Menu coming soon', 'pazhamei-core' ); ?></p>
					<?php else : ?>
						<ul class="pz-cooking-week__dishes">
							<?php foreach ( $pz_row['slots'] as $pz_meal ) : ?>
								<?php if ( $pz_meal ) : ?>
									<li><?php echo esc_html( (string) $pz_meal['name'] ); ?></li>
								<?php endif; ?>
							<?php endforeach; ?>
						</ul>
						<?php
						$pz_n     = $pz_row['nutrition'];
						$pz_facts = array_filter(
							array(
								$pz_n['kcal'] ? $pz_n['kcal'] . ' kcal' : '',
								/* translators: %d: grams. */
								$pz_n['protein'] ? sprintf( __( '%d g protein', 'pazhamei-core' ), $pz_n['protein'] ) : '',
								/* translators: %d: grams. */
								$pz_n['carbs'] ? sprintf( __( '%d g carbs', 'pazhamei-core' ), $pz_n['carbs'] ) : '',
								/* translators: %d: grams. */
								$pz_n['fat'] ? sprintf( __( '%d g fat', 'pazhamei-core' ), $pz_n['fat'] ) : '',
							)
						);
						if ( $pz_facts ) :
							?>
							<p class="pz-cooking-week__facts"><?php echo esc_html( implode( ' · ', $pz_facts ) ); ?></p>
						<?php endif; ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Saved blocks, already rendered. ?>
		<p class="pz-cooking-week__soon-note"><?php esc_html_e( 'Menu coming soon: this week’s dishes appear here once the menu is published.', 'pazhamei-core' ); ?></p>
	<?php endif; ?>
	<p class="pz-cooking-week__more"><a class="pz-arrow" href="<?php echo esc_url( $pz_link ); ?>"><?php esc_html_e( 'View this week’s menu', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'arrow-right', 13 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a></p>
</div>
