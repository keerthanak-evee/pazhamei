<?php
/**
 * Dashboard part: tomorrow's lunch card (the dark green card).
 *
 * States: scheduled, skipped, paused, queued (plan starts later), none.
 * The tray picture on the right is one fixed image; only the text is the
 * customer's own.
 *
 * Variables from render.php: $pz_hero, $pz_home, $pz_assets.
 *
 * @package Pazhamei
 */

use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_state = $pz_hero['state'];
$pz_day   = $pz_hero['day'];
$pz_ctx   = array(
	'day' => array(
		'date'    => $pz_day['date'],
		'display' => $pz_day['display'],
	),
);
?>
<section class="pz-dash__hero pz-dash__hero--<?php echo esc_attr( $pz_state ); ?>" aria-label="<?php echo esc_attr( $pz_hero['title'] ); ?>"
	<?php echo wp_interactivity_data_wp_context( $pz_ctx ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<div class="pz-dash__hero-text">
	<?php if ( '' !== $pz_hero['todayNote'] && 'paused' !== $pz_state ) : ?>
		<p class="pz-dash__today"><?php echo esc_html( $pz_hero['todayNote'] ); ?></p>
	<?php endif; ?>
	<?php if ( in_array( $pz_state, array( 'scheduled', 'skipped' ), true ) ) : ?>
		<p class="pz-dash__timing"><?php echo Icons::svg( 'sun', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( $pz_hero['when'] ); ?></p>
		<h2><?php echo esc_html( $pz_hero['title'] ); ?></h2>
		<?php if ( 'skipped' === $pz_state ) : ?>
			<p class="pz-dash__note"><?php esc_html_e( 'You skipped this lunch. It has moved to the end of your plan.', 'pazhamei-core' ); ?></p>
		<?php else : ?>
			<div class="pz-dash__lines">
				<?php foreach ( $pz_day['rows'] as $pz_row ) : ?>
					<div class="pz-dash__line">
						<span class="pz-dash__count"><?php echo Icons::diet_mark( $pz_row['type'], 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( $pz_row['count'] . ' ' . $pz_row['label'] ); ?></span>
						<span class="pz-dash__dish">
							<?php if ( $pz_row['ready'] ) : ?>
								<strong><?php echo esc_html( $pz_row['dish'] ); ?></strong>
								<?php if ( $pz_row['kcal'] > 0 ) : ?>
									<small><?php echo esc_html( '~' . $pz_row['kcal'] . ' kcal per box' ); ?></small>
								<?php endif; ?>
							<?php else : ?>
								<strong class="pz-dash__soon"><?php esc_html_e( 'Menu coming soon', 'pazhamei-core' ); ?></strong>
							<?php endif; ?>
						</span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<div class="pz-dash__actions">
			<?php if ( $pz_day['menuReady'] ) : ?>
				<button type="button" class="pz-dash__btn pz-dash__btn--gold" data-wp-on--click="actions.openMeals" data-pz-dialog="pz-meals-<?php echo esc_attr( $pz_day['date'] ); ?>">
					<?php echo esc_html( sprintf( /* translators: %d: number of meals */ _n( 'View %d meal', 'View %d meals', $pz_day['lunches'], 'pazhamei-core' ), $pz_day['lunches'] ) ); ?>
					<?php echo Icons::svg( 'angle-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
				</button>
			<?php endif; ?>
			<?php if ( $pz_day['canSkip'] ) : ?>
				<button type="button" class="pz-dash__btn pz-dash__btn--ghost" data-wp-on--click="actions.skip" data-wp-bind--disabled="state.busy"><?php esc_html_e( 'Skip delivery', 'pazhamei-core' ); ?></button>
			<?php elseif ( $pz_day['canUndo'] ) : ?>
				<button type="button" class="pz-dash__btn pz-dash__btn--ghost" data-wp-on--click="actions.undo" data-wp-bind--disabled="state.busy"><?php echo Icons::svg( 'undo', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Undo skip', 'pazhamei-core' ); ?></button>
			<?php elseif ( $pz_day['locked'] && 'scheduled' === $pz_state ) : ?>
				<span class="pz-dash__locked"><?php echo Icons::svg( 'lock', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Locked — on its way', 'pazhamei-core' ); ?></span>
			<?php endif; ?>
		</div>

	<?php elseif ( 'paused' === $pz_state ) : ?>
		<p class="pz-dash__timing"><?php echo Icons::svg( 'pause', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'On hold', 'pazhamei-core' ); ?></p>
		<h2><?php esc_html_e( 'Paused', 'pazhamei-core' ); ?></h2>
		<p class="pz-dash__note"><?php echo esc_html( '' !== $pz_hero['pauseText'] ? $pz_hero['pauseText'] : __( 'Your lunches are paused.', 'pazhamei-core' ) ); ?></p>
		<div class="pz-dash__actions">
			<button type="button" class="pz-dash__btn pz-dash__btn--gold" data-wp-on--click="actions.resume" data-wp-bind--disabled="state.busy"><?php echo Icons::svg( 'play', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Resume deliveries', 'pazhamei-core' ); ?></button>
		</div>

	<?php elseif ( 'queued' === $pz_state ) : ?>
		<p class="pz-dash__timing"><?php echo Icons::svg( 'calendar', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Coming up', 'pazhamei-core' ); ?></p>
		<h2><?php echo esc_html( $pz_hero['queuedText'] ); ?></h2>
		<p class="pz-dash__note"><?php esc_html_e( 'No lunch is due before then. Your first delivery appears here the day before it starts.', 'pazhamei-core' ); ?></p>

	<?php else : ?>
		<p class="pz-dash__timing"><?php echo Icons::svg( 'sun', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php echo esc_html( $pz_hero['when'] ); ?></p>
		<h2><?php esc_html_e( 'No lunches scheduled', 'pazhamei-core' ); ?></h2>
		<p class="pz-dash__note"><?php esc_html_e( 'Choose a plan to get fresh lunches delivered, Monday to Saturday.', 'pazhamei-core' ); ?></p>
		<div class="pz-dash__actions">
			<a class="pz-dash__btn pz-dash__btn--gold" href="<?php echo esc_url( home_url( '/account/meals/#plans' ) ); ?>"><?php esc_html_e( 'Choose a plan', 'pazhamei-core' ); ?><?php echo Icons::svg( 'angle-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a>
		</div>
	<?php endif; ?>
	</div>
	<img class="pz-dash__trays" src="<?php echo esc_url( $pz_assets . 'hero-trays.webp' ); ?>" alt="" width="810" height="810" loading="eager" decoding="async">
</section>
