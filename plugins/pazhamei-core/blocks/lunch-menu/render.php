<?php
/**
 * Front-end output of the pz/lunch-menu block (/account/meals, section 1).
 *
 * The rotation menu (the weekly menu template, Week 1 of 4 and so on, no dates) as the owner's prototype shows it: meal-type
 * tabs, a week selector, a big day card (tray photo with numbered badges 1 to
 * 5, the five dishes with calories), six day cards, "Week at a glance" and a
 * PDF link. Signed-in customers only. Nothing personal is shown here.
 *
 * PHP prints the frame and hands the weeks to view.js as JSON; view.js draws
 * the changing parts (store pz/lunch-menu). With no published menu at all the
 * block shows a friendly "being planned" message instead.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Plans;
use Pazhamei\Rest\PortalState;
use Pazhamei\Services\LunchMenuView;
use Pazhamei\Settings;
use Pazhamei\Storefront\Icons;
use Pazhamei\Woo\OrderBuilder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The lunch menu shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! PortalState::is_customer() ) {
	return;
}

$pz_title = '' !== trim( (string) ( $attributes['title'] ?? '' ) ) ? (string) $attributes['title'] : __( 'Lunch menu', 'pazhamei-core' );
$pz_weeks = LunchMenuView::weeks();

// "Choose a plan" menu: the plans this customer can buy (the trial only when it is on and they may have it).
$pz_trial_no = OrderBuilder::trial_refusal( get_current_user_id() );
$pz_plans    = array();
foreach ( Plans::all() as $pz_slug => $pz_plan ) {
	if ( 'TRIAL' === $pz_plan['code'] && null !== $pz_trial_no ) {
		continue;
	}
	$pz_plans[] = array(
		'label' => 1 === $pz_plan['meals'] ? __( '1 day', 'pazhamei-core' ) : sprintf( /* translators: %d: number of days. */ __( '%d days', 'pazhamei-core' ), $pz_plan['meals'] ),
		'url'   => OrderBuilder::url( $pz_slug ),
	);
}

$pz_serving = trim( (string) Settings::get( 'serving_sizes' ) );
$pz_pdf_id  = (int) Settings::get( 'menu_pdf_id' );
$pz_pdf_url = $pz_pdf_id > 0 && 'application/pdf' === get_post_mime_type( $pz_pdf_id ) ? (string) wp_get_attachment_url( $pz_pdf_id ) : '';

$pz_data = array(
	'weeks' => $pz_weeks,
	'tabs'  => LunchMenuView::tabs(),
);

$pz_arrow = static function ( string $direction ): string {
	return '<span class="pz-lunch__arrow pz-lunch__arrow--' . $direction . '">' . Icons::svg( 'chevron-down', 16 ) . '</span>';
};
?>
<section
	<?php echo get_block_wrapper_attributes( array( 'class' => 'pz-lunch', 'id' => 'menu' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/lunch-menu"
	data-wp-init="callbacks.init"
	data-wp-on--click="actions.click"
	data-wp-on--change="actions.change"
	aria-labelledby="pz-lunch-title"
>
	<div class="pz-lunch__heading">
		<h1 id="pz-lunch-title" class="pz-lunch__title"><?php echo esc_html( $pz_title ); ?></h1>
		<?php if ( $pz_weeks ) : ?>
			<div class="pz-lunch__tools">
				<div class="pz-lunch__diet" role="group" aria-label="<?php esc_attr_e( 'Meal type', 'pazhamei-core' ); ?>">
					<?php foreach ( LunchMenuView::tabs() as $pz_code => $pz_short ) : ?>
						<button type="button" data-act="type" data-type="<?php echo esc_attr( $pz_code ); ?>" aria-pressed="<?php echo 'VEG' === $pz_code ? 'true' : 'false'; ?>">
							<?php echo Icons::diet_mark( $pz_code, 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
							<?php echo esc_html( $pz_short ); ?>
						</button>
					<?php endforeach; ?>
				</div>
				<div class="pz-lunch__weeks">
					<button type="button" data-act="week-prev" aria-label="<?php esc_attr_e( 'Previous menu week', 'pazhamei-core' ); ?>"><?php echo $pz_arrow( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
					<label>
						<span data-ref="week-name"></span>
						<?php echo Icons::svg( 'chevron-down', 12 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<select data-ref="week-select" aria-label="<?php esc_attr_e( 'Menu week', 'pazhamei-core' ); ?>"></select>
					</label>
					<button type="button" data-act="week-next" aria-label="<?php esc_attr_e( 'Next menu week', 'pazhamei-core' ); ?>"><?php echo $pz_arrow( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( ! $pz_weeks ) : ?>
		<p class="pz-lunch__empty" role="status"><?php esc_html_e( 'The lunch menu is being planned. Please check back soon.', 'pazhamei-core' ); ?></p>
	<?php else : ?>
		<article class="pz-lunch__spot" aria-live="polite">
			<div class="pz-lunch__stage">
				<div class="pz-lunch__tray" data-ref="tray"></div>
				<button type="button" class="pz-lunch__day-arrow pz-lunch__day-arrow--prev" data-act="day-prev" aria-label="<?php esc_attr_e( 'Previous lunch', 'pazhamei-core' ); ?>"><?php echo $pz_arrow( 'left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
				<button type="button" class="pz-lunch__day-arrow pz-lunch__day-arrow--next" data-act="day-next" aria-label="<?php esc_attr_e( 'Next lunch', 'pazhamei-core' ); ?>"><?php echo $pz_arrow( 'right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
			</div>
			<div class="pz-lunch__info">
				<div class="pz-lunch__day-title">
					<h2 data-ref="day-title"></h2>
					<span class="pz-lunch__kcal" data-ref="day-kcal" hidden></span>
				</div>
				<div class="pz-lunch__rows" data-ref="rows"></div>
				<p class="pz-lunch__contains" data-ref="contains" hidden></p>
				<div class="pz-lunch__foot">
					<?php if ( $pz_plans ) : ?>
						<details class="pz-lunch__choose" data-ref="choose">
							<summary class="pz-lunch__btn"><?php esc_html_e( 'Choose a plan', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'chevron-down', 12 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></summary>
							<ul>
								<?php foreach ( $pz_plans as $pz_option ) : ?>
									<li><a href="<?php echo esc_url( $pz_option['url'] ); ?>"><?php echo esc_html( $pz_option['label'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</details>
					<?php endif; ?>
					<?php if ( '' !== $pz_serving ) : ?>
						<button type="button" class="pz-lunch__link" data-act="serving"><span class="pz-lunch__i" aria-hidden="true">i</span><?php esc_html_e( 'Serving sizes', 'pazhamei-core' ); ?></button>
					<?php endif; ?>
				</div>
			</div>
		</article>

		<div class="pz-lunch__week-head">
			<h2 data-ref="week-title"></h2>
			<button type="button" class="pz-lunch__link" data-act="glance"><?php esc_html_e( 'Week at a glance', 'pazhamei-core' ); ?></button>
		</div>
		<div class="pz-lunch__days" data-ref="days" role="group" aria-labelledby="pz-lunch-title"></div>
		<div class="pz-lunch__extra">
			<span><?php esc_html_e( 'Calories are estimated per lunch.', 'pazhamei-core' ); ?> <span data-ref="illustrative" hidden><?php esc_html_e( 'Photos are illustrative.', 'pazhamei-core' ); ?></span></span>
			<?php if ( '' !== $pz_pdf_url ) : ?>
				<a href="<?php echo esc_url( $pz_pdf_url ); ?>" download><span class="pz-lunch__down"><?php echo Icons::svg( 'arrow-right', 13 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span><?php esc_html_e( 'All 12 weeks (PDF)', 'pazhamei-core' ); ?></a>
			<?php endif; ?>
		</div>

		<dialog class="pz-lunch__dialog" data-ref="glance-dialog" aria-labelledby="pz-lunch-glance-title">
			<div class="pz-lunch__dialog-head">
				<h2 id="pz-lunch-glance-title" data-ref="glance-title"></h2>
				<button type="button" data-act="close" aria-label="<?php esc_attr_e( 'Close', 'pazhamei-core' ); ?>"><?php echo Icons::svg( 'close', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
			</div>
			<div data-ref="glance-body"></div>
		</dialog>
		<?php if ( '' !== $pz_serving ) : ?>
			<dialog class="pz-lunch__dialog pz-lunch__dialog--small" data-ref="serving-dialog" aria-labelledby="pz-lunch-serving-title">
				<div class="pz-lunch__dialog-head">
					<h2 id="pz-lunch-serving-title"><?php esc_html_e( 'Serving sizes', 'pazhamei-core' ); ?></h2>
					<button type="button" data-act="close" aria-label="<?php esc_attr_e( 'Close', 'pazhamei-core' ); ?>"><?php echo Icons::svg( 'close', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
				</div>
				<?php echo wp_kses_post( wpautop( esc_html( $pz_serving ) ) ); ?>
			</dialog>
		<?php endif; ?>

		<script type="application/json" data-ref="data"><?php echo wp_json_encode( $pz_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HTML characters escaped. ?></script>
	<?php endif; ?>
</section>
