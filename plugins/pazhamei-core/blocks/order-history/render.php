<?php
/**
 * Front end of the pz/order-history block: the Subscriptions page (/account/subscriptions).
 *
 * From the top, as in the owner's prototype (21 Dec 2026):
 * - "My plan" (the same card as the Dashboard, with Pause / Resume);
 * - "Every delivery": meals left by type, delivered so far, next and final delivery;
 * - "Next pack": a link to buy the next plan (it starts after this one ends);
 * - "Subscription history": a table of every pack (Services\HistoryView), newest
 *   first, with original → revised end date, delivered / total, the payment
 *   reference when there is one and a status pill. Delivered and not delivered
 *   days sit in a fold under each row.
 * Payments and receipts are on /account/payments.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Rest\PortalState;
use Pazhamei\Services\Engine;
use Pazhamei\Services\HistoryView;
use Pazhamei\Services\HomeView;
use Pazhamei\Settings;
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
$pz_home    = HomeView::live( Engine::live(), $pz_user_id, Settings::site( 'delivery_window' ) );
$pz_plan    = $pz_home['plan'];
$pz_dash    = PortalState::dashboard();
wp_interactivity_state( 'pz/dashboard', $pz_dash + array( 'reload' => true ) );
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
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-history pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?> data-wp-interactive="pz/dashboard" data-wp-init="callbacks.start">
	<p class="pz-dash__error" role="alert" data-wp-bind--hidden="!state.message" data-wp-text="state.message" hidden></p>
	<?php include __DIR__ . '/parts/current.php'; ?>

	<section class="pz-card pz-history__card" aria-labelledby="pz-history-packs">
		<h2 id="pz-history-packs"><?php esc_html_e( 'Subscription history', 'pazhamei-core' ); ?></h2>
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
		<p><a class="pz-dash__link" href="<?php echo esc_url( home_url( '/account/payments/' ) ); ?>"><?php echo Icons::svg( 'receipt', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG. ?><?php esc_html_e( 'Payments & invoices', 'pazhamei-core' ); ?></a></p>
	</section>
</div>
