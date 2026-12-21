<?php
/**
 * Orders tab: the customer's WooCommerce orders (read only).
 *
 * Refunds stay in WooCommerce: "Open in WooCommerce" is shown to administrators only.
 *
 * Variables: $pz_p (profile data).
 *
 * @package Pazhamei
 */

use Pazhamei\Manage\ManageUi;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pz_is_owner = current_user_can( 'manage_woocommerce' );
?>
<section class="pz-m-card">
	<h2><?php esc_html_e( 'Orders', 'pazhamei-core' ); ?></h2>
	<?php if ( ! $pz_p['orders'] ) : ?>
		<p class="pz-m-empty"><?php esc_html_e( 'No orders yet.', 'pazhamei-core' ); ?></p>
	<?php else : ?>
		<div class="pz-m-scroll">
			<table class="pz-m-table">
				<thead><tr>
					<th><?php esc_html_e( 'Order', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'Date', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'Items', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'Total', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'Status', 'pazhamei-core' ); ?></th>
					<th><?php esc_html_e( 'Payment ref', 'pazhamei-core' ); ?></th>
					<?php if ( $pz_is_owner ) : ?><th></th><?php endif; ?>
				</tr></thead>
				<tbody>
				<?php foreach ( $pz_p['orders'] as $pz_order ) : ?>
					<tr>
						<td><?php echo esc_html( '#' . $pz_order['number'] ); ?></td>
						<td><?php echo esc_html( $pz_order['date'] ); ?></td>
						<td><?php echo esc_html( $pz_order['lines'] ); ?></td>
						<td><?php echo esc_html( ManageUi::money( $pz_order['total'] ) ); ?></td>
						<td><?php echo esc_html( $pz_order['status'] ); ?></td>
						<td><?php echo esc_html( '' !== $pz_order['ref'] ? $pz_order['ref'] : '—' ); ?></td>
						<?php if ( $pz_is_owner ) : ?>
							<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders&action=edit&id=' . (int) $pz_order['id'] ) ); ?>"><?php esc_html_e( 'Open in WooCommerce', 'pazhamei-core' ); ?></a></td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
	<p class="pz-m-sub"><?php esc_html_e( 'Refunds are made in WooCommerce. Cancelling a pack never refunds anything.', 'pazhamei-core' ); ?></p>
</section>
