<?php
/**
 * Front-end output of the pz/menu-sample block (the menu tabs on /plans).
 *
 * One meal type's published menu for the week shown now (Monday to
 * Saturday; on a Sunday the coming week), as the theme's menu table:
 * Day, Grain, Protein, Gravy, Vegetables, Finish. If this week has nothing
 * published yet, next week is used. With nothing published at all it says
 * "Menu coming soon". Dish names only: never prices (Domain\MenuSample).
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\MenuSample;
use Pazhamei\Domain\Plans;
use Pazhamei\Services\Engine;
use Pazhamei\Services\MenuDisplay;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_type  = Plans::is_meal_type( (string) ( $attributes['mealType'] ?? '' ) ) ? (string) $attributes['mealType'] : 'VEG';
$pz_label = Plans::MEAL_TYPES[ $pz_type ];
$pz_weeks = MenuDisplay::weeks( Engine::live()->today() );

$pz_rows = array();
$pz_week = $pz_weeks[0];
foreach ( $pz_weeks as $pz_candidate ) {
	$pz_rows = MenuSample::rows( $pz_candidate['days'], $pz_type );
	if ( $pz_rows ) {
		$pz_week = $pz_candidate;
		break;
	}
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-menu-sample' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<?php if ( ! $pz_rows ) : ?>
		<p class="pz-menu-sample__soon">
			<?php
			/* translators: %s: meal type, e.g. "vegetarian". */
			echo esc_html( sprintf( __( 'Menu coming soon: the %s menu will appear here once it is published.', 'pazhamei-core' ), strtolower( $pz_label ) ) );
			?>
		</p>
	<?php else : ?>
		<figure class="wp-block-table is-style-pz-menu-table">
			<table class="has-fixed-layout">
				<thead>
					<tr>
						<?php foreach ( MenuSample::columns() as $pz_column ) : ?>
							<th><?php echo esc_html( $pz_column ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $pz_rows as $pz_row ) : ?>
						<tr>
							<?php foreach ( $pz_row as $pz_cell ) : ?>
								<td><?php echo '' !== $pz_cell ? esc_html( $pz_cell ) : '—'; ?></td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<figcaption class="wp-element-caption">
				<?php echo Icons::diet_mark( $pz_type, 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
				<?php
				$pz_first = $pz_week['days'][0]['date'] ?? '';
				$pz_last  = $pz_week['days'][5]['date'] ?? '';
				echo esc_html(
					sprintf(
						/* translators: 1: meal type, 2: first date, 3: last date. */
						__( '%1$s lunches, %2$s to %3$s. The menu changes every week.', 'pazhamei-core' ),
						$pz_label,
						\Pazhamei\Domain\Dates::display( $pz_first ),
						\Pazhamei\Domain\Dates::display( $pz_last )
					)
				);
				?>
			</figcaption>
		</figure>
	<?php endif; ?>
</div>
