<?php
/**
 * Dashboard part: one popup per day listing the five dishes.
 *
 * For each meal type that day: the dishes in plate order (Grain, Protein,
 * Gravy, Vegetables, Finish) with their kcal, and the box total. The popup
 * is a native <dialog>; the buttons that open it carry data-pz-dialog.
 * Skip / Undo skip are offered here too, for a day that can still change.
 *
 * Variables from render.php: $pz_home.
 *
 * @package Pazhamei
 */

use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( array_merge( $pz_home['upcoming'], $pz_home['extraDays'] ?? array() ) as $pz_day ) :
	if ( ! $pz_day['menuReady'] ) {
		continue;
	}
	$pz_id    = 'pz-meals-' . $pz_day['date'];
	$pz_total = array_sum( array_map( static fn( array $row ): int => $row['kcal'] * $row['count'], $pz_day['rows'] ) );
	$pz_ctx   = array(
		'day' => array(
			'date'    => $pz_day['date'],
			'display' => $pz_day['display'],
		),
	);
	?>
	<dialog id="<?php echo esc_attr( $pz_id ); ?>" class="pz-dash__dialog" aria-labelledby="<?php echo esc_attr( $pz_id ); ?>-title" data-wp-on--click="actions.dialogClick"
		<?php echo wp_interactivity_data_wp_context( $pz_ctx ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
		<div class="pz-dash__dialog-body">
			<div class="pz-dash__dialog-head">
				<div>
					<h2 id="<?php echo esc_attr( $pz_id ); ?>-title"><?php echo esc_html( $pz_day['short'] ); ?></h2>
					<p><?php echo esc_html( sprintf( /* translators: 1: meals, 2: status */ _n( '%1$d box · %2$s', '%1$d boxes · %2$s', $pz_day['lunches'], 'pazhamei-core' ), $pz_day['lunches'], $pz_day['chip'] ) ); ?></p>
				</div>
				<button type="button" class="pz-dash__dialog-close" data-wp-on--click="actions.closeMeals" aria-label="<?php esc_attr_e( 'Close', 'pazhamei-core' ); ?>"><?php echo Icons::svg( 'close', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
			</div>

			<?php foreach ( $pz_day['rows'] as $pz_row ) : ?>
				<section class="pz-dash__box">
					<h3><?php echo Icons::diet_mark( $pz_row['type'], 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( sprintf( /* translators: 1: count, 2: type, 3: kcal */ __( 'Inside one %2$s box (%1$d a day) · ~%3$d kcal', 'pazhamei-core' ), $pz_row['count'], $pz_row['label'], $pz_row['kcal'] ) ); ?></h3>
					<ol>
						<?php foreach ( $pz_row['dishes'] as $pz_i => $pz_dish ) : ?>
							<li>
								<span class="pz-dash__num"><?php echo esc_html( (string) ( $pz_i + 1 ) ); ?></span>
								<span class="pz-dash__dish-name"><strong><?php echo esc_html( $pz_dish['name'] ); ?></strong><?php if ( '' !== $pz_dish['slotLabel'] ) : ?><small><?php echo esc_html( $pz_dish['slotLabel'] ); ?></small><?php endif; ?></span>
								<?php if ( $pz_dish['kcal'] > 0 ) : ?>
									<span class="pz-dash__kcal"><?php echo esc_html( '~' . $pz_dish['kcal'] . ' kcal' ); ?></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ol>
				</section>
			<?php endforeach; ?>

			<p class="pz-dash__dialog-note">
				<?php
				echo esc_html(
					$pz_total > 0
						? sprintf( /* translators: %s: kcal */ __( 'Calories are estimates. All the boxes together add up to about %s kcal. Pictures are illustrative.', 'pazhamei-core' ), number_format_i18n( $pz_total ) )
						: __( 'Pictures are illustrative.', 'pazhamei-core' )
				);
				?>
			</p>

			<?php if ( $pz_day['canSkip'] ) : ?>
				<button type="button" class="pz-dash__btn pz-dash__btn--green pz-dash__btn--wide" data-wp-on--click="actions.skip" data-wp-bind--disabled="state.busy">
					<?php echo esc_html( sprintf( /* translators: %d: lunches */ _n( 'Skip this lunch', 'Skip all %d lunches', $pz_day['lunches'], 'pazhamei-core' ), $pz_day['lunches'] ) ); ?>
				</button>
			<?php elseif ( $pz_day['canUndo'] ) : ?>
				<button type="button" class="pz-dash__btn pz-dash__btn--green pz-dash__btn--wide" data-wp-on--click="actions.undo" data-wp-bind--disabled="state.busy"><?php esc_html_e( 'Undo skip', 'pazhamei-core' ); ?></button>
			<?php elseif ( $pz_day['locked'] ) : ?>
				<p class="pz-dash__locked pz-dash__locked--dialog"><?php echo Icons::svg( 'lock', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Locked — on its way', 'pazhamei-core' ); ?></p>
			<?php endif; ?>
		</div>
	</dialog>
<?php endforeach; ?>
