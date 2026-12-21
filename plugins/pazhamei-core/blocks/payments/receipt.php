<?php
/**
 * Payments: one printable Receipt (included by render.php for the customer's own order).
 *
 * Not a tax invoice: Pazhamei is not GST registered, so there are no tax
 * lines. Shows who it is from, the order, what was bought (the order's own
 * lines, the delivery fee and any coupon), the total paid, how it was paid and
 * the Razorpay reference when there is one. "Print" uses the browser; the rest
 * of the page (menu, header, footer) is hidden when printing.
 *
 * Variables from render.php: $pz_candidate (the WC_Order).
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Money;
use Pazhamei\Install\PolicyContent;
use Pazhamei\Settings;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_order = $pz_candidate;
$pz_when  = $pz_order->get_date_created();
$pz_ref   = 'razorpay' === $pz_order->get_payment_method() ? (string) $pz_order->get_transaction_id() : '';
$pz_name  = trim( $pz_order->get_billing_first_name() . ' ' . $pz_order->get_billing_last_name() );
$pz_addr  = array_filter(
	array(
		$pz_order->get_billing_address_1(),
		$pz_order->get_billing_address_2(),
		trim( $pz_order->get_billing_city() . ' ' . $pz_order->get_billing_postcode() ),
	)
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-pay pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<p class="pz-pay__tools">
		<a class="pz-dash__link" href="<?php echo esc_url( isset( $pz_back ) ? $pz_back : home_url( "/account/payments/" ) ); ?>"><?php echo Icons::svg( 'angle-left', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( "All orders", "pazhamei-core" ); ?></a>
		<button type="button" class="pz-btn" onclick="window.print()"><?php echo Icons::svg( 'print', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?>&nbsp;<?php esc_html_e( 'Print receipt', 'pazhamei-core' ); ?></button>
	</p>

	<article class="pz-card pz-receipt" aria-labelledby="pz-receipt-title">
		<header class="pz-receipt__head">
			<div>
				<h2 id="pz-receipt-title"><?php esc_html_e( 'Receipt', 'pazhamei-core' ); ?></h2>
				<p><?php echo esc_html( sprintf( /* translators: %s: order number */ __( 'Order #%s', 'pazhamei-core' ), $pz_order->get_order_number() ) ); ?> · <?php echo esc_html( $pz_when ? wp_date( 'j M Y', $pz_when->getTimestamp() ) : '' ); ?></p>
			</div>
			<p class="pz-receipt__from">
				<strong>PAZHAMEI PRIVATE LIMITED</strong><br>
				<?php echo esc_html( PolicyContent::REGISTERED_OFFICE ); ?><br>
				<?php echo esc_html( Settings::site( 'support_email' ) ); ?>
			</p>
		</header>

		<div class="pz-receipt__to">
			<p><strong><?php esc_html_e( 'Billed to', 'pazhamei-core' ); ?></strong><br>
				<?php echo esc_html( $pz_name ); ?><br>
				<?php echo esc_html( implode( ', ', $pz_addr ) ); ?>
			</p>
			<p><strong><?php esc_html_e( 'Payment', 'pazhamei-core' ); ?></strong><br>
				<?php echo esc_html( $pz_order->get_payment_method_title() ); ?><br>
				<?php echo esc_html( wc_get_order_status_name( $pz_order->get_status() ) ); ?>
				<?php if ( '' !== $pz_ref ) : ?>
					<br><?php echo esc_html( sprintf( /* translators: %s: Razorpay payment ID */ __( 'Razorpay ref %s', 'pazhamei-core' ), $pz_ref ) ); ?>
				<?php endif; ?>
			</p>
		</div>

		<table class="pz-receipt__lines">
			<thead>
				<tr><th scope="col"><?php esc_html_e( 'Item', 'pazhamei-core' ); ?></th><th scope="col"><?php esc_html_e( 'Qty', 'pazhamei-core' ); ?></th><th scope="col"><?php esc_html_e( 'Amount', 'pazhamei-core' ); ?></th></tr>
			</thead>
			<tbody>
				<?php foreach ( $pz_order->get_items() as $pz_item ) : ?>
					<tr>
						<td><?php echo esc_html( $pz_item->get_name() ); ?></td>
						<td><?php echo esc_html( (string) $pz_item->get_quantity() ); ?></td>
						<td><?php echo esc_html( Money::rupees( (float) $pz_item->get_total() ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				<?php foreach ( $pz_order->get_fees() as $pz_fee ) : ?>
					<tr>
						<td><?php echo esc_html( $pz_fee->get_name() ); ?></td>
						<td></td>
						<td><?php echo esc_html( Money::rupees( (float) $pz_fee->get_total() ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if ( (float) $pz_order->get_discount_total() > 0 ) : ?>
					<tr>
						<td><?php esc_html_e( 'Discount', 'pazhamei-core' ); ?></td>
						<td></td>
						<td>− <?php echo esc_html( Money::rupees( (float) $pz_order->get_discount_total() ) ); ?></td>
					</tr>
				<?php endif; ?>
			</tbody>
			<tfoot>
				<tr><th scope="row" colspan="2"><?php esc_html_e( 'Total paid', 'pazhamei-core' ); ?></th><td><?php echo esc_html( Money::rupees( (float) $pz_order->get_total() ) ); ?></td></tr>
			</tfoot>
		</table>

		<p class="pz-receipt__note"><?php esc_html_e( 'This is a receipt for your payment. It is not a tax invoice.', 'pazhamei-core' ); ?></p>
	</article>
</div>
