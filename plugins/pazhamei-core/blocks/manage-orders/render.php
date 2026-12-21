<?php
/**
 * Front end of the pz/manage-orders block: /manage/orders.
 *
 * A read view of WooCommerce orders: plan, lunches a day by meal type, start
 * date, coupon, delivery charge, total, payment status and the Razorpay
 * reference. Filters by date, status and plan. ?receipt=<id> shows the
 * printable receipt (the customer's own receipt layout) for any order.
 * Refunds stay in WooCommerce: "Open in WooCommerce" is for administrators.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\ManageOrders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin order list shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() ) {
	return;
}

ManageUi::boot();
$pz_base = home_url( '/manage/order-list/' );

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen.
$pz_receipt = isset( $_GET['receipt'] ) ? absint( wp_unslash( $_GET['receipt'] ) ) : 0;
if ( $pz_receipt > 0 ) {
	$pz_candidate = ManageOrders::find( $pz_receipt );
	if ( $pz_candidate ) {
		$pz_back = $pz_base;
		include dirname( __DIR__ ) . '/payments/receipt.php';
		return;
	}
}
$pz_f = array(
	'from'   => isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '',
	'to'     => isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '',
	'status' => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '',
	'plan'   => isset( $_GET['plan'] ) ? sanitize_text_field( wp_unslash( $_GET['plan'] ) ) : '',
);
// phpcs:enable
$pz_rows   = ManageOrders::list( $pz_f );
$pz_is_own = current_user_can( 'manage_woocommerce' );
$pz_status = array();
foreach ( wc_get_order_statuses() as $pz_slug => $pz_name ) {
	$pz_status[ preg_replace( '/^wc-/', '', $pz_slug ) ] = $pz_name;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-orders pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>
	<p class="pz-m-sub"><?php esc_html_e( 'Read only. Refunds are made in WooCommerce.', 'pazhamei-core' ); ?></p>

	<form class="pz-m-search" method="get" action="<?php echo esc_url( $pz_base ); ?>">
		<label class="pz-m-field"><span><?php esc_html_e( 'From', 'pazhamei-core' ); ?></span><input type="date" name="from" value="<?php echo esc_attr( $pz_f['from'] ); ?>"></label>
		<label class="pz-m-field"><span><?php esc_html_e( 'To', 'pazhamei-core' ); ?></span><input type="date" name="to" value="<?php echo esc_attr( $pz_f['to'] ); ?>"></label>
		<select name="status" aria-label="<?php esc_attr_e( 'Status', 'pazhamei-core' ); ?>">
			<option value=""><?php esc_html_e( 'All statuses', 'pazhamei-core' ); ?></option>
			<?php foreach ( $pz_status as $pz_code => $pz_name ) : ?>
				<option value="<?php echo esc_attr( $pz_code ); ?>" <?php selected( $pz_f['status'], $pz_code ); ?>><?php echo esc_html( $pz_name ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="plan" aria-label="<?php esc_attr_e( 'Plan', 'pazhamei-core' ); ?>">
			<option value=""><?php esc_html_e( 'All plans', 'pazhamei-core' ); ?></option>
			<?php foreach ( array( 'TRIAL' => 'Trial', 'D6' => '6-day', 'D26' => '26-day' ) as $pz_code => $pz_name ) : ?>
				<option value="<?php echo esc_attr( $pz_code ); ?>" <?php selected( $pz_f['plan'], $pz_code ); ?>><?php echo esc_html( $pz_name ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="pz-m-btn"><?php esc_html_e( 'Filter', 'pazhamei-core' ); ?></button>
	</form>

	<p class="pz-m-sub"><?php echo esc_html( sprintf( /* translators: %d: number of orders */ _n( '%d order', '%d orders', count( $pz_rows ), 'pazhamei-core' ), count( $pz_rows ) ) . ( count( $pz_rows ) >= ManageOrders::LIMIT ? ' (newest ' . ManageOrders::LIMIT . ' shown)' : '' ) ); ?></p>

	<div class="pz-m-card">
		<?php if ( ! $pz_rows ) : ?>
			<p class="pz-m-empty"><?php esc_html_e( 'No orders match.', 'pazhamei-core' ); ?></p>
		<?php else : ?>
			<div class="pz-m-scroll">
				<table class="pz-m-table">
					<thead><tr>
						<th><?php esc_html_e( 'Order', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Customer', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Plan', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Lunches a day', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Starts', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Total', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Payment', 'pazhamei-core' ); ?></th>
						<th></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $pz_rows as $pz_row ) : ?>
						<tr>
							<td><?php echo esc_html( '#' . $pz_row['number'] ); ?><br><small><?php echo esc_html( $pz_row['date'] ); ?></small></td>
							<td>
								<?php if ( $pz_row['customerId'] > 0 ) : ?>
									<a href="<?php echo esc_url( add_query_arg( 'c', $pz_row['customerId'], home_url( '/manage/customers/' ) ) ); ?>"><?php echo esc_html( '' !== $pz_row['customer'] ? $pz_row['customer'] : '#' . $pz_row['customerId'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( '' !== $pz_row['customer'] ? $pz_row['customer'] : '—' ); ?>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $pz_row['plan'] ); ?></td>
							<td><?php echo esc_html( $pz_row['mix'] ); ?></td>
							<td><?php echo esc_html( $pz_row['start'] ); ?></td>
							<td>
								<strong><?php echo esc_html( ManageUi::money( $pz_row['total'] ) ); ?></strong>
								<?php if ( '' !== $pz_row['coupon'] ) : ?><br><small><?php echo esc_html( $pz_row['coupon'] . ' −' . ManageUi::money( $pz_row['discount'] ) ); ?></small><?php endif; ?>
								<?php if ( $pz_row['delivery'] > 0 ) : ?><br><small><?php echo esc_html( 'Delivery ' . ManageUi::money( $pz_row['delivery'] ) ); ?></small><?php endif; ?>
							</td>
							<td>
								<?php echo ManageUi::chip( $pz_row['statusName'], $pz_row['paid'] ? 'ok' : ( in_array( $pz_row['status'], array( 'failed', 'cancelled', 'refunded' ), true ) ? 'bad' : 'warn' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
								<?php if ( '' !== $pz_row['ref'] ) : ?><br><small><?php echo esc_html( 'Razorpay ' . $pz_row['ref'] ); ?></small><?php endif; ?>
							</td>
							<td>
								<a href="<?php echo esc_url( add_query_arg( 'receipt', $pz_row['id'], $pz_base ) ); ?>"><?php esc_html_e( 'Receipt', 'pazhamei-core' ); ?></a>
								<?php if ( $pz_is_own ) : ?>
									<br><a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders&action=edit&id=' . (int) $pz_row['id'] ) ); ?>"><?php esc_html_e( 'Open in WooCommerce', 'pazhamei-core' ); ?></a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>
