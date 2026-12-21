<?php
/**
 * Dashboard part: the "My plan" card.
 *
 * Status, days left with a progress bar, meals left by type, the last
 * delivery, Manage plan (to Subscriptions) and Pause / Resume. Pause uses
 * the existing form: the server shows the new end date before the customer
 * confirms. Hidden when there is no plan (the lunch card then offers "Choose
 * a plan").
 *
 * Variables from render.php: $pz_plan, $pz_dash.
 *
 * @package Pazhamei
 */

use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $pz_plan ) {
	return;
}
$pz_ctx = array(
	'pauseOpen' => false,
	'mode'      => 'until-date',
	'start'     => $pz_plan['pauseStarts'][0]['date'] ?? '',
	'end'       => '',
	'preview'   => '',
	'previewOk' => false,
);
?>
<section class="pz-dash__plan" aria-label="<?php esc_attr_e( 'My plan', 'pazhamei-core' ); ?>"
	<?php echo wp_interactivity_data_wp_context( $pz_ctx ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<div class="pz-dash__plan-head">
		<h2><?php esc_html_e( 'My plan', 'pazhamei-core' ); ?></h2>
		<span class="pz-dash__chip<?php echo $pz_plan['paused'] ? ' is-paused' : ''; ?>"><?php echo esc_html( $pz_plan['status'] ); ?></span>
	</div>
	<p class="pz-dash__plan-sub"><?php echo esc_html( $pz_plan['summary'] ); ?></p>

	<div class="pz-dash__balance">
		<p class="pz-dash__progress-label">
			<strong><?php echo esc_html( sprintf( /* translators: %d: days */ _n( '%d day left', '%d days left', $pz_plan['daysLeft'], 'pazhamei-core' ), $pz_plan['daysLeft'] ) ); ?></strong>
			<span><?php echo esc_html( sprintf( /* translators: 1: days used, 2: plan days */ __( '%1$d of %2$d used', 'pazhamei-core' ), $pz_plan['used'], $pz_plan['total'] ) ); ?></span>
		</p>
		<progress max="<?php echo esc_attr( (string) max( 1, $pz_plan['total'] ) ); ?>" value="<?php echo esc_attr( (string) $pz_plan['used'] ); ?>" aria-label="<?php esc_attr_e( 'Delivery days used', 'pazhamei-core' ); ?>"></progress>
		<p class="pz-dash__meals-left">
			<b><?php echo esc_html( sprintf( /* translators: %d: meals */ _n( '%d meal left', '%d meals left', $pz_plan['mealsLeft'], 'pazhamei-core' ), $pz_plan['mealsLeft'] ) ); ?></b>
			<span><?php echo esc_html( $pz_plan['mealsMix'] ); ?></span>
		</p>
	</div>

	<p class="pz-dash__ends"><?php echo Icons::svg( 'calendar', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
		<?php echo esc_html( '' !== $pz_plan['lastDelivery'] ? sprintf( /* translators: %s: date */ __( 'Last delivery on %s', 'pazhamei-core' ), $pz_plan['lastDelivery'] ) : __( 'End date updates when you resume', 'pazhamei-core' ) ); ?>
	</p>
	<?php if ( '' !== $pz_plan['nextPlan'] ) : ?>
		<p class="pz-dash__next"><?php echo esc_html( $pz_plan['nextPlan'] ); ?></p>
	<?php endif; ?>

	<div class="pz-dash__plan-actions">
		<a class="pz-dash__btn pz-dash__btn--green" href="<?php echo esc_url( home_url( '/account/subscriptions/' ) ); ?>"><?php esc_html_e( 'Manage plan', 'pazhamei-core' ); ?></a>
		<?php if ( $pz_plan['canResume'] ) : ?>
			<button type="button" class="pz-dash__btn pz-dash__btn--outline" data-wp-on--click="actions.resume" data-wp-bind--disabled="state.busy"><?php esc_html_e( 'Resume', 'pazhamei-core' ); ?></button>
		<?php elseif ( $pz_plan['canPause'] ) : ?>
			<button type="button" class="pz-dash__btn pz-dash__btn--outline" data-wp-on--click="actions.togglePause" data-wp-bind--aria-expanded="context.pauseOpen" aria-controls="pz-pause-panel"><?php esc_html_e( 'Pause', 'pazhamei-core' ); ?></button>
		<?php endif; ?>
	</div>

	<?php if ( $pz_plan['canPause'] ) : ?>
		<form id="pz-pause-panel" class="pz-pause" data-wp-bind--hidden="!state.pauseVisible" data-wp-on--submit="actions.confirmPause" hidden>
			<fieldset>
				<legend><?php esc_html_e( 'Pause my lunches', 'pazhamei-core' ); ?></legend>
				<p class="pz-pause__field">
					<label for="pz-pause-start"><?php esc_html_e( 'First day without meals', 'pazhamei-core' ); ?></label>
					<select id="pz-pause-start" data-wp-on--change="actions.setStart">
						<?php foreach ( $pz_plan['pauseStarts'] as $pz_i => $pz_opt ) : ?>
							<option value="<?php echo esc_attr( $pz_opt['date'] ); ?>" <?php selected( 0, $pz_i ); ?>><?php echo esc_html( $pz_opt['display'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p class="pz-pause__choice">
					<label><input type="radio" name="pz-pause-mode" value="until-date" checked data-wp-on--change="actions.setMode" /> <?php esc_html_e( 'Until a date', 'pazhamei-core' ); ?></label>
					<label><input type="radio" name="pz-pause-mode" value="until-resume" data-wp-on--change="actions.setMode" /> <?php esc_html_e( 'Until I resume', 'pazhamei-core' ); ?></label>
				</p>
				<p class="pz-pause__field" data-wp-bind--hidden="state.isOpenEnded">
					<label for="pz-pause-end"><?php esc_html_e( 'Last day without meals', 'pazhamei-core' ); ?></label>
					<input type="date" id="pz-pause-end" data-wp-bind--min="context.start" data-wp-on--change="actions.setEnd" />
				</p>
				<p class="pz-pause__preview" role="status" data-wp-text="context.preview"></p>
				<p class="pz-pause__buttons">
					<button type="submit" class="pz-dash__btn pz-dash__btn--green" data-wp-bind--disabled="!state.canConfirm"><?php esc_html_e( 'Confirm pause', 'pazhamei-core' ); ?></button>
					<button type="button" class="pz-dash__btn pz-dash__btn--text" data-wp-on--click="actions.togglePause"><?php esc_html_e( 'Cancel', 'pazhamei-core' ); ?></button>
				</p>
			</fieldset>
		</form>
	<?php endif; ?>
</section>
