<?php
/**
 * Front-end output of the pz/order-builder block (/account/order/).
 *
 * Step 1 of 2: the customer picks one plan length and 1 to 5 lunches a day of
 * any mix of Veg, Non-Veg and Mixed, and may add a coupon. The green panel
 * shows the meal total; "Continue to delivery" goes to the checkout, where
 * the delivery charge and start date are chosen.
 *
 * Every price here comes from the server (Woo\OrderBuilder::page_state); each
 * change is sent to POST /pz/v1/order/cart, which rebuilds the cart and sends
 * back WooCommerce's own totals (view.js). The heading and intro are the
 * block's inner blocks ($content), so the owner can edit them.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\LunchMix;
use Pazhamei\Install\MediaImporter;
use Pazhamei\Settings;
use Pazhamei\Storefront\Icons;
use Pazhamei\Woo\OrderBuilder;
use Pazhamei\Woo\StoreGuard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_village = MediaImporter::find( 'order-village' );
$pz_village = $pz_village > 0 ? (string) wp_get_attachment_image_url( $pz_village, 'large' ) : '';
$pz_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'pz-order',
		'style' => '' !== $pz_village ? '--pz-order-village:url(' . esc_url( $pz_village ) . ')' : '',
	)
);

// Only signed-in customers build orders (the portal guard sends others to sign in first).
if ( ! is_user_logged_in() || ! current_user_can( 'pz_customer' ) || wp_is_serving_rest_request() ) {
	printf( '<div %s>%s<p class="pz-order__note">%s</p></div>', $pz_wrapper, $content, esc_html__( 'Sign in as a customer to build your order.', 'pazhamei-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the wrapper; $content is the saved inner blocks.
	return;
}

if ( ! StoreGuard::allows_current_user() ) {
	printf(
		'<div %s>%s<p class="pz-order__note" role="status">%s</p><p><a class="wp-element-button" href="%s">%s</a></p></div>',
		$pz_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this.
		$content, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Saved inner blocks.
		esc_html( \Pazhamei\Domain\StoreGate::NOTICE ),
		esc_url( home_url( '/contact/#contact' ) ),
		esc_html__( 'Talk to the kitchen', 'pazhamei-core' )
	);
	return;
}

OrderBuilder::load_cart();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the plan shown first.
$pz_requested = isset( $_GET['plan'] ) ? sanitize_key( wp_unslash( $_GET['plan'] ) ) : '';
$pz_page      = OrderBuilder::page_state( get_current_user_id(), $pz_requested );
$pz_plans     = $pz_page['plans'];
$pz_max       = (int) $pz_page['max'];
$pz_start     = $pz_page['start'];
$pz_mix       = array();
foreach ( array_keys( LunchMix::SHORT ) as $pz_type ) {
	$pz_mix[ $pz_type ] = (int) ( $pz_start['mix'][ $pz_type ] ?? 0 );
}

wp_interactivity_state(
	'pz/order-builder',
	array(
		'plans'          => $pz_plans,
		'max'            => $pz_max,
		'plan'           => (string) $pz_start['plan'],
		'mix'            => $pz_mix,
		'coupon'         => (string) $pz_start['coupon'],
		'couponOpen'     => false,
		'couponInput'    => '',
		'couponError'    => '',
		'server'         => null,
		'busy'           => false,
		'synced'         => false,
		'dialog'         => '',
		'pendingPlan'    => '',
		'summaryInView'  => false,
		'live'           => '',
		'pageError'      => '',
		'endpoint'       => esc_url_raw( rest_url( 'pz/v1/order/cart' ) ),
		'nonce'          => wp_create_nonce( 'wp_rest' ),
		'checkoutUrl'    => wc_get_checkout_url(),
	)
);

$pz_lengths = array(
	'trial'  => array( 'icon' => 'sun', 'title' => __( '1 day', 'pazhamei-core' ), 'note' => __( 'Trial', 'pazhamei-core' ) ),
	'6-day'  => array( 'icon' => 'week', 'title' => __( '6 days', 'pazhamei-core' ), 'note' => __( 'Weekly', 'pazhamei-core' ) ),
	'26-day' => array( 'icon' => 'month', 'title' => __( '26 days', 'pazhamei-core' ), 'note' => __( 'Monthly', 'pazhamei-core' ) ),
);
$pz_meals   = array(
	'VEG'    => array( 'image' => 'order-veg', 'text' => __( 'Rice, sambar, kootu, poriyal, curd and appalam', 'pazhamei-core' ) ),
	'NONVEG' => array( 'image' => 'order-nonveg', 'text' => __( 'Chicken, fish or egg with Tamil sides', 'pazhamei-core' ) ),
	'MIXED'  => array( 'image' => 'order-mixed', 'text' => __( 'Veg and non-veg on different days', 'pazhamei-core' ) ),
);

/**
 * One of the prototype's line icons (design/order-builder), drawn with the text colour.
 *
 * @param string $name Icon name.
 */
$pz_icon = static function ( string $name ): string {
	$paths = array(
		'sun'    => array( '0 0 48 48', 'M4 32h40m-33 6h26m-20 5h14M12 32a12 12 0 1 1 24 0M24 5v8m-14-3 4.5 6.5M3 20l6.4 3.5M38 10l-4.5 6.5M45 20l-6.4 3.5' ),
		'week'   => array( '0 0 48 48', 'M10 9h28a5 5 0 0 1 5 5v23a5 5 0 0 1-5 5H10a5 5 0 0 1-5-5V14a5 5 0 0 1 5-5ZM5 19h38M15 5v9M33 5v9M14 26h4m5 0h3m5 0h3M14 34h4m5 0h3m5 0h3' ),
		'month'  => array( '0 0 48 48', 'M10 8h28a5 5 0 0 1 5 5v24a5 5 0 0 1-5 5H10a5 5 0 0 1-5-5V13a5 5 0 0 1 5-5ZM5 17h38M15 4v8M33 4v8M13 23h1m6 0h1m6 0h1m6 0h1M13 29.5h1m6 0h1m6 0h1m6 0h1M13 36h1m6 0h1m6 0h1m6 0h1' ),
		'minus'  => array( '0 0 24 24', 'M5.5 12h13' ),
		'plus'   => array( '0 0 24 24', 'M5.5 12h13M12 5.5v13' ),
		'coupon' => array( '0 0 24 24', 'M4 6h16q2 0 2 2v2a2.2 2.2 0 0 0 0 4v2q0 2-2 2H4q-2 0-2-2v-2a2.2 2.2 0 0 0 0-4V8q0-2 2-2Z M8 7v1m0 3v2m0 3v1m5-3 4-4m-4 0h.1m3.9 4h.1' ),
		'reset'  => array( '0 0 24 24', 'M3 5v6h6M3 11a9 9 0 1 1 2 7' ),
		'book'   => array( '0 0 24 24', 'M12 6Q7 3 2 4v15q5-1 10 1.5Q17 18 22 19V4q-5-1-10 2Zm0 0v14M5 9q2-.2 4 .65m-4 3q2-.2 4 .65M15 9.65Q17 8.8 19 9m-4 4.3q2-.85 4-.65' ),
		'days'   => array( '0 0 24 24', 'M6 5h12a3 3 0 0 1 3 3v10a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V8a3 3 0 0 1 3-3ZM7.5 3v4m9-4v4M3 10h18M8 14h.1m3.9 0h.1m3.9 0h.1M8 17h.1m3.9 0h.1' ),
		'ride'   => array( '0 0 54 48', 'M7 36a6 6 0 1 0 12 0a6 6 0 1 0-12 0M36 36a6 6 0 1 0 12 0a6 6 0 1 0-12 0M18 36h13c1-7 5-12 11-12L37 8h-7m9 6h5v-4h-6m0 7-4 9-6 4h-3v-7H11c-5 1-7 5-7 10m21-10 1-4H9v4M6 18V8h13v10M11 8V5h4v3m27 28-3-8' ),
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="pz-order__ico pz-order__ico--' . esc_attr( $name ) . '" viewBox="' . esc_attr( $paths[ $name ][0] ) . '" aria-hidden="true" focusable="false"><path d="' . esc_attr( $paths[ $name ][1] ) . '"/></svg>';
};

$pz_carrier = MediaImporter::find( 'order-carrier' );
?>
<div <?php echo $pz_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?> data-wp-interactive="pz/order-builder" data-wp-init="callbacks.start" data-wp-class--is-busy="state.busy">
	<ol class="pz-steps" aria-label="<?php esc_attr_e( 'Order steps', 'pazhamei-core' ); ?>">
		<li class="pz-steps__step is-current" aria-current="step"><span class="pz-steps__num">1</span><?php esc_html_e( 'Your meals', 'pazhamei-core' ); ?></li>
		<li class="pz-steps__step"><span class="pz-steps__num">2</span><?php esc_html_e( 'Delivery & payment', 'pazhamei-core' ); ?></li>
	</ol>

	<div class="pz-order__grid">
		<div class="pz-order__work">
			<div class="pz-order__intro"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Saved inner blocks (heading and intro). ?></div>

			<div class="pz-order__lengths" role="group" aria-label="<?php esc_attr_e( 'Plan length', 'pazhamei-core' ); ?>">
				<?php foreach ( $pz_lengths as $pz_slug => $pz_length ) : ?>
					<?php
					if ( ! isset( $pz_plans[ $pz_slug ] ) ) {
						continue;
					}
					$pz_refusal = (string) $pz_plans[ $pz_slug ]['refusal'];
					?>
					<button type="button" class="pz-order__length" <?php echo wp_interactivity_data_wp_context( array( 'slug' => $pz_slug ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
						aria-pressed="<?php echo $pz_slug === $pz_start['plan'] ? 'true' : 'false'; ?>"
						data-wp-bind--aria-pressed="state.lengthPressed"
						data-wp-on--click="actions.pickPlan"
						<?php if ( '' !== $pz_refusal ) : ?>
							aria-disabled="true" aria-describedby="pz-order-trial-note"
						<?php endif; ?>>
						<?php echo $pz_icon( $pz_length['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
						<span class="pz-order__length-text"><b><?php echo esc_html( $pz_length['title'] ); ?></b><?php echo esc_html( $pz_length['note'] ); ?></span>
						<i class="pz-order__tick" aria-hidden="true"><?php echo Icons::svg( 'check', 11 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></i>
					</button>
				<?php endforeach; ?>
			</div>
			<?php if ( isset( $pz_plans['trial'] ) && '' !== $pz_plans['trial']['refusal'] ) : ?>
				<p class="pz-order__trial-note" id="pz-order-trial-note"><?php echo esc_html( $pz_plans['trial']['refusal'] ); ?></p>
			<?php endif; ?>

			<div class="pz-order__meals-head">
				<h2><?php esc_html_e( 'Meals per day', 'pazhamei-core' ); ?></h2>
				<p class="pz-order__meter">
					<?php if ( $pz_max <= 6 ) : ?>
						<span class="pz-order__bars" aria-hidden="true">
							<?php for ( $pz_i = 0; $pz_i < $pz_max; $pz_i++ ) : ?>
								<i <?php echo wp_interactivity_data_wp_context( array( 'bar' => $pz_i ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?> data-wp-class--is-on="state.barOn"></i>
							<?php endfor; ?>
						</span>
					<?php endif; ?>
					<span data-wp-text="state.countText"></span>
				</p>
			</div>

			<div class="pz-order__meals">
				<?php foreach ( $pz_meals as $pz_type => $pz_meal ) : ?>
					<?php
					$pz_name  = LunchMix::SHORT[ $pz_type ];
					$pz_label = sprintf( /* translators: %s: Veg, Non-Veg or Mixed. */ __( '%s meals per day', 'pazhamei-core' ), $pz_name );
					$pz_image = MediaImporter::find( $pz_meal['image'] );
					?>
					<article class="pz-order__meal" <?php echo wp_interactivity_data_wp_context( array( 'type' => $pz_type ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
						<?php if ( $pz_image > 0 ) : ?>
							<?php echo wp_get_attachment_image( $pz_image, 'medium', false, array( 'class' => 'pz-order__dish', 'alt' => '', 'loading' => 'eager' ) ); ?>
						<?php else : ?>
							<span class="pz-order__dish" aria-hidden="true"></span>
						<?php endif; ?>
						<div class="pz-order__meal-info">
							<h3><?php echo Icons::diet_mark( $pz_type, 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?> <?php echo esc_html( $pz_name ); ?></h3>
							<p><?php echo esc_html( $pz_meal['text'] ); ?></p>
						</div>
						<p class="pz-order__price"><b data-wp-text="state.rowPrice"></b><small data-wp-text="state.rowPer"></small></p>
						<div class="pz-order__stepper" role="group" aria-label="<?php echo esc_attr( $pz_label ); ?>">
							<button type="button" class="pz-order__step" data-wp-on--click="actions.less" data-wp-bind--aria-disabled="state.lessOff" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: e.g. "Veg meals per day". */ __( 'Fewer %s', 'pazhamei-core' ), $pz_label ) ); ?>"><?php echo $pz_icon( 'minus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
							<output aria-live="off" data-wp-text="state.rowQty"><?php echo (int) $pz_mix[ $pz_type ]; ?></output>
							<button type="button" class="pz-order__step" data-wp-on--click="actions.more" data-wp-bind--aria-disabled="state.moreOff" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: e.g. "Veg meals per day". */ __( 'More %s', 'pazhamei-core' ), $pz_label ) ); ?>"><?php echo $pz_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<div class="pz-order__tools">
				<a class="pz-order__link" href="<?php echo esc_url( home_url( '/plans/#menu' ) ); ?>"><?php echo $pz_icon( 'book' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'View sample menu', 'pazhamei-core' ); ?></a>
				<button type="button" class="pz-order__reset" data-wp-on--click="actions.askReset" data-wp-bind--disabled="state.nothingChosen"><?php echo $pz_icon( 'reset' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Start over', 'pazhamei-core' ); ?></button>
			</div>
			<p class="pz-order__limit" role="status" data-wp-text="state.limitText" data-wp-bind--hidden="!state.limitText"></p>
		</div>

		<aside class="pz-order__aside">
			<section class="pz-order__summary" id="pz-order-summary" aria-labelledby="pz-order-sum-heading" data-wp-init="callbacks.watchSummary">
				<div class="pz-order__sum-top">
					<?php if ( $pz_carrier > 0 ) : ?>
						<?php echo wp_get_attachment_image( $pz_carrier, 'medium', false, array( 'class' => 'pz-order__carrier', 'alt' => '' ) ); ?>
					<?php endif; ?>
					<h2 id="pz-order-sum-heading"><?php esc_html_e( 'Order summary', 'pazhamei-core' ); ?></h2>
					<p class="pz-order__sum-plan"><?php echo $pz_icon( 'days' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span data-wp-text="state.sumPlan"></span></p>
					<p class="pz-order__sum-count" data-wp-text="state.sumCount"></p>
				</div>

				<div class="pz-order__items">
					<?php foreach ( array_keys( $pz_meals ) as $pz_type ) : ?>
						<div class="pz-order__item" <?php echo wp_interactivity_data_wp_context( array( 'type' => $pz_type ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?> data-wp-bind--hidden="!state.rowQtyNum">
							<div><strong><?php echo esc_html( LunchMix::SHORT[ $pz_type ] ); ?></strong><small data-wp-text="state.itemEach"></small></div>
							<b data-wp-text="state.itemTotal"></b>
						</div>
					<?php endforeach; ?>
					<p class="pz-order__items-empty" data-wp-bind--hidden="state.count"><?php echo esc_html( sprintf( /* translators: %d: most lunches per order. */ __( 'Add 1 to %d meals per day to see your total.', 'pazhamei-core' ), $pz_max ) ); ?></p>
				</div>

				<div class="pz-order__coupon">
					<button type="button" class="pz-order__coupon-toggle" aria-controls="pz-order-coupon-form" data-wp-bind--aria-expanded="state.couponOpen" data-wp-bind--hidden="state.coupon" data-wp-bind--disabled="!state.valid" data-wp-on--click="actions.toggleCoupon">
						<?php echo $pz_icon( 'coupon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span><?php esc_html_e( 'Apply coupon', 'pazhamei-core' ); ?></span><?php echo Icons::svg( 'chevron-down', 14, 'pz-order__chev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
					</button>
					<form class="pz-order__coupon-form" id="pz-order-coupon-form" data-wp-bind--hidden="!state.couponOpen" data-wp-on--submit="actions.applyCoupon" hidden>
						<div>
							<input type="text" maxlength="40" autocomplete="off" aria-label="<?php esc_attr_e( 'Coupon code', 'pazhamei-core' ); ?>" placeholder="<?php esc_attr_e( 'Coupon code', 'pazhamei-core' ); ?>" data-wp-bind--value="state.couponInput" data-wp-on--input="actions.typeCoupon" />
							<button type="submit"><?php esc_html_e( 'Apply', 'pazhamei-core' ); ?></button>
						</div>
						<p class="pz-order__coupon-error" role="alert" data-wp-text="state.couponError" data-wp-bind--hidden="!state.couponError"></p>
					</form>
					<p class="pz-order__coupon-on" data-wp-bind--hidden="!state.coupon">
						<span data-wp-text="state.couponLabel"></span>
						<button type="button" data-wp-on--click="actions.removeCoupon"><?php esc_html_e( 'Remove', 'pazhamei-core' ); ?></button>
					</p>
				</div>

				<div class="pz-order__totals">
					<div><span><?php esc_html_e( 'Subtotal', 'pazhamei-core' ); ?></span><b data-wp-text="state.subtotal"></b></div>
					<div class="pz-order__discount" data-wp-bind--hidden="!state.discount"><span><?php esc_html_e( 'Coupon discount', 'pazhamei-core' ); ?></span><b data-wp-text="state.discount"></b></div>
					<div class="pz-order__total"><span><?php esc_html_e( 'Meal total', 'pazhamei-core' ); ?></span><b data-wp-text="state.mealTotal"></b></div>
					<p><?php esc_html_e( 'Delivery charge and start date are chosen on the next step.', 'pazhamei-core' ); ?></p>
				</div>

				<p class="pz-order__error" role="alert" data-wp-text="state.pageError" data-wp-bind--hidden="!state.pageError"></p>
				<button type="button" class="pz-order__next" data-wp-on--click="actions.next" data-wp-bind--disabled="!state.valid">
					<span><?php esc_html_e( 'Continue to delivery', 'pazhamei-core' ); ?></span><?php echo Icons::svg( 'arrow-right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
				</button>
			</section>
			<div class="pz-order__service">
				<?php echo $pz_icon( 'ride' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>
				<div><b><?php echo esc_html( sprintf( /* translators: %s: delivery window, e.g. "by 11:30 AM". */ __( 'Delivered %s', 'pazhamei-core' ), (string) Settings::get( 'delivery_window' ) ) ); ?></b><span><?php esc_html_e( 'Monday to Saturday in Chennai', 'pazhamei-core' ); ?></span></div>
			</div>
		</aside>
	</div>

	<div class="pz-order__bar" data-wp-class--is-out="state.summaryInView">
		<a class="pz-order__bar-total" href="#pz-order-summary"><span><?php esc_html_e( 'Meal total', 'pazhamei-core' ); ?></span><b data-wp-text="state.mealTotal"></b></a>
		<button type="button" class="pz-order__bar-next" data-wp-on--click="actions.next" data-wp-bind--disabled="!state.valid"><span><?php esc_html_e( 'Continue', 'pazhamei-core' ); ?></span><?php echo Icons::svg( 'arrow-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></button>
	</div>

	<dialog class="pz-order__dialog" aria-labelledby="pz-order-dialog-heading" data-wp-watch="callbacks.showDialog" data-wp-on--close="actions.closeDialog">
		<h2 id="pz-order-dialog-heading" data-wp-text="state.dialogHeading"></h2>
		<p data-wp-text="state.dialogText"></p>
		<div class="pz-order__compare" data-wp-bind--hidden="!state.dialogCompare">
			<div><span data-wp-text="state.compareFrom"></span><span data-wp-text="state.compareFromTotal"></span></div>
			<div><span data-wp-text="state.compareTo"></span><span data-wp-text="state.compareToTotal"></span></div>
		</div>
		<div class="pz-order__choice">
			<button type="button" class="pz-order__confirm" data-wp-on--click="actions.confirmDialog" data-wp-text="state.dialogConfirm"></button>
			<button type="button" class="pz-order__cancel" data-wp-on--click="actions.cancelDialog" data-wp-text="state.dialogCancel" autofocus></button>
		</div>
	</dialog>
	<p class="screen-reader-text" aria-live="polite" aria-atomic="true" data-wp-text="state.live"></p>
</div>
