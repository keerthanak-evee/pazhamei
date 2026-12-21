<?php
/**
 * Front end of the pz/payments block: Payments & invoices (/account/payments).
 *
 * The signed-in customer's WooCommerce orders (HPOS-safe wc_get_orders): order
 * number, date, what was bought, amount, status and the Razorpay payment
 * reference when there is one. Each order opens a printable Receipt on the
 * same page (/account/payments/?receipt=<order id>). Pazhamei is not GST
 * registered, so it is a "Receipt", never a "Tax invoice". Refunds are
 * handled offline: nothing here calculates one.
 *
 * Only the customer's own orders are ever shown or opened.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Money;
use Pazhamei\Rest\PortalState;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The customer’s payments and receipts show here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! PortalState::is_customer() || ! function_exists( 'wc_get_orders' ) ) {
	return;
}

$pz_uid    = get_current_user_id();
$pz_orders = wc_get_orders(
	array(
		'customer_id' => $pz_uid,
		'limit'       => 100,
		'orderby'     => 'date',
		'order'       => 'DESC',
		'status'      => array_keys( wc_get_order_statuses() ),
	)
);

// A receipt is requested: show it if the order is this customer's own.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page; the owner check below is the guard.
$pz_receipt_id = isset( $_GET['receipt'] ) ? absint( wp_unslash( $_GET['receipt'] ) ) : 0;
if ( $pz_receipt_id > 0 ) {
	foreach ( $pz_orders as $pz_candidate ) {
		if ( $pz_candidate instanceof WC_Order && $pz_candidate->get_id() === $pz_receipt_id ) {
			include __DIR__ . '/receipt.php';
			return;
		}
	}
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-pay pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<section class="pz-card" aria-labelledby="pz-pay-history">
		<h2 id="pz-pay-history"><?php echo Icons::svg( 'receipt', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Order history', 'pazhamei-core' ); ?></h2>
		<?php if ( ! $pz_orders ) : ?>
			<p class="pz-pay__empty"><?php esc_html_e( 'No payments yet.', 'pazhamei-core' ); ?> <a href="<?php echo esc_url( home_url( '/account/meals/#plans' ) ); ?>"><?php esc_html_e( 'Choose a plan', 'pazhamei-core' ); ?></a></p>
		<?php else : ?>
			<ul class="pz-pay__list">
				<?php foreach ( $pz_orders as $pz_order ) : ?>
					<?php
					if ( ! $pz_order instanceof WC_Order ) {
						continue;
					}
					$pz_lines = array();
					foreach ( $pz_order->get_items() as $pz_item ) {
						$pz_lines[] = $pz_item->get_name() . ' × ' . $pz_item->get_quantity();
					}
					$pz_when = $pz_order->get_date_created();
					$pz_ref  = 'razorpay' === $pz_order->get_payment_method() ? (string) $pz_order->get_transaction_id() : '';
					$pz_url  = add_query_arg( 'receipt', $pz_order->get_id(), home_url( '/account/payments/' ) );
					?>
					<li>
						<a class="pz-pay__row" href="<?php echo esc_url( $pz_url ); ?>">
							<span class="pz-pay__order">
								<strong><?php echo esc_html( sprintf( /* translators: %s: order number */ __( 'Order #%s', 'pazhamei-core' ), $pz_order->get_order_number() ) ); ?></strong>
								<small><?php echo esc_html( $pz_when ? wp_date( 'j M Y', $pz_when->getTimestamp() ) : '' ); ?></small>
							</span>
							<span class="pz-pay__what">
								<?php echo esc_html( implode( ', ', $pz_lines ) ); ?>
								<?php if ( '' !== $pz_ref ) : ?>
									<small><?php echo esc_html( sprintf( /* translators: %s: Razorpay payment ID */ __( 'Razorpay ref %s', 'pazhamei-core' ), $pz_ref ) ); ?></small>
								<?php endif; ?>
							</span>
							<span class="pz-pay__status" data-status="<?php echo esc_attr( $pz_order->get_status() ); ?>"><?php echo esc_html( wc_get_order_status_name( $pz_order->get_status() ) ); ?></span>
							<span class="pz-pay__amount"><?php echo esc_html( Money::rupees( (float) $pz_order->get_total() ) ); ?></span>
							<span class="pz-pay__go"><span class="screen-reader-text"><?php esc_html_e( 'Open receipt', 'pazhamei-core' ); ?></span><?php echo Icons::svg( 'angle-right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="pz-field__hint"><?php esc_html_e( 'Open an order to see and print its receipt.', 'pazhamei-core' ); ?></p>
		<?php endif; ?>
	</section>
</div>
