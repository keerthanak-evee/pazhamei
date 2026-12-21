<?php
/**
 * Front-end output of the pz/pincode-check block: "Do we deliver to you?".
 *
 * Shown only while Pazhamei → Delivery areas has active pincodes
 * (Domain\Pincodes::checker_visible). The pincode → area list goes into the
 * page, so the check runs in the browser without a server call (view.js, same
 * rules as Domain\Pincodes::check). It answers "Yes, we deliver to <area>"
 * or "Not yet"; delivery charges are never shown here (only at checkout). Without JavaScript the form submits to the page
 * with ?pz_pincode=… and the answer is printed here by PHP.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\EnquiryLink;
use Pazhamei\Domain\Pincodes;
use Pazhamei\Services\DeliveryAreaService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_served = DeliveryAreaService::served_pincodes();
if ( ! Pincodes::checker_visible( $pz_served ) ) {
	if ( wp_is_serving_rest_request() ) {
		echo '<p>' . esc_html__( 'The pincode checker is hidden until Pazhamei > Delivery areas has active pincodes.', 'pazhamei-core' ) . '</p>';
	}
	return;
}
// Pincode => area name only (no charges: visitors never see prices).
$pz_areas = array_map( static fn( $a ) => $a['area'], DeliveryAreaService::served() );

// No-JavaScript answer (?pz_pincode=600032).
$pz_typed  = isset( $_GET['pz_pincode'] ) && is_string( $_GET['pz_pincode'] ) ? sanitize_text_field( wp_unslash( $_GET['pz_pincode'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check.
$pz_result = '' !== $pz_typed ? Pincodes::check( $pz_typed, $pz_served ) : '';
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-pincode-check' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?> data-served="<?php echo esc_attr( (string) wp_json_encode( (object) $pz_areas ) ); ?>">
	<form class="pz-pincode-check__form" method="get" action="#pz-pincode-check" id="pz-pincode-check">
		<label for="pz-pincode-check-input"><?php esc_html_e( 'Do we deliver to you?', 'pazhamei-core' ); ?></label>
		<span class="pz-pincode-check__row">
			<input id="pz-pincode-check-input" name="pz_pincode" type="text" inputmode="numeric" pattern="[1-9][0-9]{5}" maxlength="6" placeholder="<?php esc_attr_e( 'Your pincode, e.g. 600032', 'pazhamei-core' ); ?>" value="<?php echo esc_attr( $pz_typed ); ?>" autocomplete="postal-code" aria-describedby="pz-pincode-check-result" />
			<button type="submit" class="wp-element-button"><?php esc_html_e( 'Check', 'pazhamei-core' ); ?></button>
		</span>
	</form>
	<div class="pz-pincode-check__result" id="pz-pincode-check-result" role="status" aria-live="polite">
		<?php if ( Pincodes::CHECK_SERVED === $pz_result ) : ?>
			<p class="is-yes">
				<?php
				/* translators: %s: area name, e.g. Porur. */
				echo esc_html( sprintf( __( 'Yes, we deliver to %s', 'pazhamei-core' ), $pz_areas[ $pz_typed ] ?? $pz_typed ) );
				?>
			</p>
		<?php elseif ( Pincodes::CHECK_NOT_SERVED === $pz_result ) : ?>
			<p class="is-no"><?php esc_html_e( 'Not yet in your area —', 'pazhamei-core' ); ?> <a href="<?php echo esc_url( home_url( EnquiryLink::fallback( '' ) ) ); ?>" data-pz-pincode-enquire><?php esc_html_e( 'leave your details', 'pazhamei-core' ); ?></a></p>
		<?php elseif ( Pincodes::CHECK_INVALID === $pz_result ) : ?>
			<p class="is-no"><?php esc_html_e( 'Please enter a 6-digit pincode, like 600032.', 'pazhamei-core' ); ?></p>
		<?php endif; ?>
	</div>
</div>
