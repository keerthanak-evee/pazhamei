<?php
/**
 * Front-end output of the pz/customer-delivery block (/account).
 *
 * A fold-out with three columns: the next lunch and whether it is locked
 * (Services\WelcomeView, the same words as the dashboard), the delivery
 * address (the WooCommerce billing address on the account, which the 8 pm
 * lock copies) and the pack in one line. Open by default when the customer
 * has a pack. Read-only, so it needs no script.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Rest\PortalState;
use Pazhamei\Services\Engine;
use Pazhamei\Services\WelcomeView;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The customer’s next lunch, address and pack show here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! PortalState::is_customer() || ! class_exists( 'WC_Customer' ) ) {
	return;
}

$pz_user_id  = get_current_user_id();
$pz_view     = WelcomeView::build( Engine::live(), $pz_user_id, false );
$pz_customer = new WC_Customer( $pz_user_id );
$pz_address  = WelcomeView::address_line(
	$pz_customer->get_billing_address_1(),
	$pz_customer->get_billing_address_2(),
	$pz_customer->get_billing_city(),
	$pz_customer->get_billing_postcode()
);
?>
<details <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-delivery' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?><?php echo $pz_view['hasPack'] ? ' open' : ''; ?>>
	<summary><?php esc_html_e( 'Your delivery & subscription', 'pazhamei-core' ); ?></summary>
	<dl>
		<div>
			<dt><?php esc_html_e( 'Your next lunch', 'pazhamei-core' ); ?></dt>
			<?php if ( $pz_view['hasPack'] ) : ?>
				<dd><?php echo esc_html( $pz_view['tomorrow'] ); ?></dd>
				<?php if ( '' !== $pz_view['next'] ) : ?>
					<dd><?php echo esc_html( $pz_view['next'] ); ?></dd>
				<?php endif; ?>
			<?php else : ?>
				<dd><?php esc_html_e( 'No lunch scheduled yet.', 'pazhamei-core' ); ?></dd>
			<?php endif; ?>
		</div>
		<div>
			<dt><?php esc_html_e( 'Delivery address', 'pazhamei-core' ); ?></dt>
			<dd><?php echo esc_html( '' !== $pz_address ? $pz_address : __( 'No address saved yet.', 'pazhamei-core' ) ); ?></dd>
			<dd><a href="<?php echo esc_url( home_url( '/account/profile/' ) ); ?>"><?php esc_html_e( 'Manage address', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'arrow-right', 12 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Your subscription', 'pazhamei-core' ); ?></dt>
			<dd><?php echo esc_html( '' !== $pz_view['packLine'] ? $pz_view['packLine'] : ( $pz_view['hasPack'] ? __( 'Your next pack starts after the current one.', 'pazhamei-core' ) : __( 'You don’t have a pack yet.', 'pazhamei-core' ) ) ); ?></dd>
			<dd><a href="<?php echo esc_url( home_url( '/account/meals/#plans' ) ); ?>"><?php esc_html_e( 'Explore plans', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'arrow-right', 12 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></a></dd>
		</div>
	</dl>
</details>
