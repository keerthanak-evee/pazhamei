<?php
/**
 * Front-end output of the pz/order-history block (/account/history).
 *
 * Two parts, as in the prototype:
 * - "My subscriptions": a table of every pack (Services\HistoryView), newest
 *   first: plan and meal type, original → revised end date (from the change
 *   log), lunches delivered of the total, the payment reference and a status
 *   pill. The delivered / not delivered days sit in a fold under each row.
 * - "Payments & invoices": the customer's WooCommerce orders (HPOS-safe
 *   wc_get_orders), each linking to its order page, which works as the
 *   receipt. The Razorpay payment reference shows when the order has one.
 * Read-only, so it needs no script.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Money;
use Pazhamei\Rest\PortalState;
use Pazhamei\Services\Engine;
use Pazhamei\Services\HistoryView;
use Pazhamei\Storefront\Icons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The customer’s packs and payments show here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! PortalState::is_customer() || ! function_exists( 'wc_get_orders' ) ) {
	return;
}

$pz_user_id = get_current_user_id();
$pz_packs   = HistoryView::packs( Engine::live(), $pz_user_id );
$pz_orders  = wc_get_orders(
	array(
		'customer_id' => $pz_user_id,
		'limit'       => 50,
		'orderby'     => 'date',
		'order'       => 'DESC',
		'status'      => array_keys( wc_get_order_statuses() ),
	)
);

// The payment reference of an order: the Razorpay payment ID, when there is one.
$pz_refs = array();
foreach ( $pz_orders as $pz_order ) {
	if ( $pz_order instanceof WC_Order && 'razorpay' === $pz_order->get_payment_method() && '' !== (string) $pz_order->get_transaction_id() ) {
		$pz_refs[ $pz_order->get_id() ] = (string) $pz_order->get_transaction_id();
	}
}

// The reference column shows only when at least one pack has a reference to show.
$pz_show_refs = (bool) array_intersect( array_column( $pz_packs, 'orderId' ), array_keys( $pz_refs ) );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-history pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>>
	<section class="pz-history__card" aria-labelledby="pz-history-packs">
		<h2 id="pz-history-packs"><?php esc_html_e( 'My subscriptions', 'pazhamei-core' ); ?></h2>
		<?php if ( ! $pz_packs ) : ?>
			<p><?php esc_html_e( 'No packs yet.', 'pazhamei-core' ); ?> <a href="<?php echo esc_url( home_url( '/account/meals/#plans' ) ); ?>"><?php esc_html_e( 'Choose a plan', 'pazhamei-core' ); ?></a></p>
		<?php else : ?>
			<div class="pz-history__scroll" role="region" aria-label="<?php esc_attr_e( 'Your subscriptions', 'pazhamei-core' ); ?>" tabindex="0">
				<table class="pz-history__table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Pack', 'pazhamei-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Plan & meal type', 'pazhamei-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Original', 'pazhamei-core' ); ?> <?php echo Icons::svg( 'arrow-right', 11 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span class="screen-reader-text"> <?php esc_html_e( 'to', 'pazhamei-core' ); ?></span> <?php esc_html_e( 'revised end', 'pazhamei-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Delivered / total', 'pazhamei-core' ); ?></th>
							<?php if ( $pz_show_refs ) : ?>
								<th scope="col"><?php esc_html_e( 'Payment ref', 'pazhamei-core' ); ?></th>
							<?php endif; ?>
							<th scope="col"><?php esc_html_e( 'Status', 'pazhamei-core' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $pz_packs as $pz_pack ) : ?>
							<tr>
								<th scope="row" class="pz-history__id">#<?php echo esc_html( (string) $pz_pack['id'] ); ?></th>
								<td><?php echo esc_html( $pz_pack['name'] . ' · ' . $pz_pack['label'] ); ?> <span class="pz-history__sub">(<?php echo esc_html( $pz_pack['mealType'] ); ?>)</span></td>
								<td>
									<?php if ( $pz_pack['endRevised'] ) : ?>
										<?php echo esc_html( $pz_pack['originalEnd'] ); ?> <?php echo Icons::svg( 'arrow-right', 11 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><span class="screen-reader-text"> <?php esc_html_e( 'to', 'pazhamei-core' ); ?></span> <strong class="pz-history__revised"><?php echo esc_html( $pz_pack['end'] ); ?></strong>
									<?php else : ?>
										<?php echo esc_html( $pz_pack['end'] ); ?>
									<?php endif; ?>
								</td>
								<td>
									<?php
									echo esc_html(
										sprintf(
											/* translators: 1: lunches delivered, 2: lunches in the pack. */
											__( '%1$d / %2$d lunches', 'pazhamei-core' ),
											$pz_pack['deliveredCount'],
											$pz_pack['total']
										)
									);
									?>
									<?php if ( $pz_pack['delivered'] || $pz_pack['failed'] || $pz_pack['skipped'] ) : ?>
										<details class="pz-history__days">
											<summary><?php esc_html_e( 'Days', 'pazhamei-core' ); ?></summary>
											<?php if ( $pz_pack['delivered'] ) : ?>
												<p><strong><?php esc_html_e( 'Delivered:', 'pazhamei-core' ); ?></strong> <?php echo esc_html( implode( ', ', $pz_pack['delivered'] ) ); ?></p>
											<?php endif; ?>
											<?php if ( $pz_pack['failed'] ) : ?>
												<p><strong><?php esc_html_e( 'Not delivered:', 'pazhamei-core' ); ?></strong> <?php echo esc_html( implode( ', ', $pz_pack['failed'] ) ); ?></p>
											<?php endif; ?>
											<?php if ( $pz_pack['skipped'] ) : ?>
												<p>
													<?php
													echo esc_html(
														sprintf(
															/* translators: %d: number of skipped days. */
															_n( '%d day skipped', '%d days skipped', (int) $pz_pack['skipped'], 'pazhamei-core' ),
															$pz_pack['skipped']
														)
													);
													?>
												</p>
											<?php endif; ?>
										</details>
									<?php endif; ?>
								</td>
								<?php if ( $pz_show_refs ) : ?>
									<td class="pz-history__ref"><?php echo esc_html( $pz_refs[ $pz_pack['orderId'] ] ?? '—' ); ?></td>
								<?php endif; ?>
								<td><span class="pz-history__pill" data-status="<?php echo esc_attr( $pz_pack['status'] ); ?>"><?php echo esc_html( $pz_pack['statusLabel'] ); ?></span></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>

	<section class="pz-history__card" aria-labelledby="pz-history-payments">
		<h2 id="pz-history-payments"><?php esc_html_e( 'Payments & invoices', 'pazhamei-core' ); ?></h2>
		<?php if ( ! $pz_orders ) : ?>
			<p><?php esc_html_e( 'No payments yet.', 'pazhamei-core' ); ?></p>
		<?php else : ?>
			<ul class="pz-history__orders">
				<?php foreach ( $pz_orders as $pz_order ) : ?>
					<?php
					if ( ! $pz_order instanceof WC_Order ) {
						continue;
					}
					$pz_items = array();
					foreach ( $pz_order->get_items() as $pz_item ) {
						$pz_items[] = $pz_item->get_name();
					}
					$pz_created = $pz_order->get_date_created();
					?>
					<li class="pz-history__order">
						<span class="pz-history__order-main">
							<a href="<?php echo esc_url( $pz_order->get_view_order_url() ); ?>"><?php echo esc_html( sprintf( /* translators: %s: order number. */ __( 'Order #%s', 'pazhamei-core' ), $pz_order->get_order_number() ) ); ?></a>
							<span><?php echo esc_html( $pz_created ? wp_date( 'j M Y', $pz_created->getTimestamp() ) : '' ); ?></span>
						</span>
						<span class="pz-history__order-items">
							<?php echo esc_html( implode( ', ', $pz_items ) ); ?>
							<?php if ( isset( $pz_refs[ $pz_order->get_id() ] ) ) : ?>
								<span class="pz-history__ref"><?php echo esc_html( sprintf( /* translators: %s: Razorpay payment ID. */ __( 'Razorpay ref %s', 'pazhamei-core' ), $pz_refs[ $pz_order->get_id() ] ) ); ?></span>
							<?php endif; ?>
						</span>
						<span class="pz-history__order-total">
							<strong><?php echo esc_html( Money::rupees( (float) $pz_order->get_total() ) ); ?></strong>
							<span class="pz-history__pill"><?php echo esc_html( wc_get_order_status_name( $pz_order->get_status() ) ); ?></span>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="pz-field__hint"><?php esc_html_e( 'Open an order to see its details; it works as your receipt.', 'pazhamei-core' ); ?></p>
		<?php endif; ?>
	</section>
</div>
