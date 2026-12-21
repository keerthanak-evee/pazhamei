<?php
/**
 * Front end of the pz/manage-coupons block: /manage/coupons.
 *
 * The WooCommerce coupons: code, what it takes off (a percent or rupees,
 * off the meals only; the delivery charge is never discounted), expiry,
 * usage limits, which plans, and how many times it has been used. Create or
 * edit with the form (?edit=<id> fills it in); disable or enable with one
 * button. A disabled coupon is a draft, which WooCommerce no longer accepts.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\CouponInput;
use Pazhamei\Domain\Plans;
use Pazhamei\Domain\PriceGrid;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\ManageCoupons;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin Coupons screen shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() || ! current_user_can( 'pz_manage_settings' ) ) {
	return;
}

ManageUi::boot();
$pz_base   = home_url( '/manage/coupons/' );
$pz_coupons = ManageCoupons::all();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which coupon to fill into the form.
$pz_edit_id = isset( $_GET['edit'] ) ? absint( wp_unslash( $_GET['edit'] ) ) : 0;
$pz_edit    = array(
	'id'      => 0,
	'code'    => '',
	'type'    => 'percent',
	'amount'  => '',
	'expiry'  => '',
	'limit'   => '',
	'perUser' => '',
	'plans'   => array(),
);
foreach ( $pz_coupons as $pz_c ) {
	if ( $pz_c['id'] === $pz_edit_id ) {
		$pz_edit = array(
			'id'      => $pz_c['id'],
			'code'    => $pz_c['code'],
			'type'    => $pz_c['type'],
			'amount'  => rtrim( rtrim( number_format( $pz_c['amount'], 2, '.', '' ), '0' ), '.' ),
			'expiry'  => $pz_c['expiry'],
			'limit'   => $pz_c['limit'] > 0 ? (string) $pz_c['limit'] : '',
			'perUser' => $pz_c['perUser'] > 0 ? (string) $pz_c['perUser'] : '',
			'plans'   => $pz_c['plans'],
		);
	}
}

$pz_types = '';
foreach ( CouponInput::TYPES as $pz_code => $pz_label ) {
	$pz_types .= '<option value="' . esc_attr( $pz_code ) . '"' . selected( $pz_edit['type'], $pz_code, false ) . '>' . esc_html( $pz_label ) . '</option>';
}
$pz_plan_boxes = '';
foreach ( PriceGrid::PLANS as $pz_code ) {
	$pz_plan_boxes .= '<label class="pz-m-field"><span><input type="checkbox" name="plans[]" value="' . esc_attr( $pz_code ) . '"' . checked( in_array( $pz_code, $pz_edit['plans'], true ), true, false ) . '> ' . esc_html( Plans::short_label( Plans::slug_for_code( $pz_code ) ) ) . '</span></label>';
}
$pz_form = '<input type="hidden" name="id" value="' . esc_attr( (string) $pz_edit['id'] ) . '">'
	. ManageUi::field( 'code', __( 'Code', 'pazhamei-core' ), '<input type="text" name="code" maxlength="20" required value="' . esc_attr( $pz_edit['code'] ) . '" placeholder="WELCOME10">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ManageUi::field( 'type', __( 'What it takes off', 'pazhamei-core' ), '<select name="type">' . $pz_types . '</select>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ManageUi::field( 'amount', __( 'Amount (percent, or rupees)', 'pazhamei-core' ), '<input type="text" inputmode="decimal" name="amount" required value="' . esc_attr( $pz_edit['amount'] ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ManageUi::field( 'expiry', __( 'Last day it works (optional)', 'pazhamei-core' ), '<input type="date" name="expiry" value="' . esc_attr( $pz_edit['expiry'] ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ManageUi::field( 'usage_limit', __( 'Times it can be used in all (empty = no limit)', 'pazhamei-core' ), '<input type="text" inputmode="numeric" name="usage_limit" value="' . esc_attr( $pz_edit['limit'] ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ManageUi::field( 'per_user_limit', __( 'Times each customer can use it (empty = no limit)', 'pazhamei-core' ), '<input type="text" inputmode="numeric" name="per_user_limit" value="' . esc_attr( $pz_edit['perUser'] ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. '<fieldset class="pz-m-field"><span>' . esc_html__( 'Works on these plans (tick none for all plans)', 'pazhamei-core' ) . '</span>' . $pz_plan_boxes . '</fieldset>'
	. '<small class="pz-m-hint">' . esc_html__( 'A coupon only reduces the meals. The delivery charge is never discounted.', 'pazhamei-core' ) . '</small>';
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-coupons pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>

	<section class="pz-m-card">
		<h2><?php echo esc_html( $pz_edit['id'] ? __( 'Edit coupon', 'pazhamei-core' ) : __( 'New coupon', 'pazhamei-core' ) ); ?></h2>
		<?php echo ManageUi::form( 'manage/coupons', 'save', $pz_form, $pz_edit['id'] ? __( 'Save coupon', 'pazhamei-core' ) : __( 'Create coupon', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
		<?php if ( $pz_edit['id'] ) : ?>
			<p><a href="<?php echo esc_url( $pz_base ); ?>"><?php esc_html_e( 'Cancel editing', 'pazhamei-core' ); ?></a></p>
		<?php endif; ?>
	</section>

	<section class="pz-m-card">
		<h2><?php echo esc_html( sprintf( /* translators: %d: number of coupons */ __( 'Coupons (%d)', 'pazhamei-core' ), count( $pz_coupons ) ) ); ?></h2>
		<?php if ( ! $pz_coupons ) : ?>
			<p class="pz-m-empty"><?php esc_html_e( 'No coupons yet.', 'pazhamei-core' ); ?></p>
		<?php else : ?>
			<div class="pz-m-scroll">
				<table class="pz-m-table">
					<thead><tr>
						<th><?php esc_html_e( 'Code', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Takes off', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Plans', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Expires', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Used', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'pazhamei-core' ); ?></th>
						<th></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $pz_coupons as $pz_c ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $pz_c['code'] ); ?></strong></td>
							<td><?php echo esc_html( $pz_c['amountText'] ); ?></td>
							<td><?php echo esc_html( $pz_c['planNames'] ); ?></td>
							<td><?php echo esc_html( '' !== $pz_c['expiry'] ? \Pazhamei\Domain\Dates::display( $pz_c['expiry'] ) : '—' ); ?></td>
							<td><?php echo esc_html( $pz_c['used'] . ( $pz_c['limit'] > 0 ? ' of ' . $pz_c['limit'] : '' ) . ( $pz_c['perUser'] > 0 ? ' (' . $pz_c['perUser'] . ' each)' : '' ) ); ?></td>
							<td>
								<?php
								if ( ! $pz_c['enabled'] ) {
									echo ManageUi::chip( 'Disabled', 'mute' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
								} elseif ( $pz_c['expired'] ) {
									echo ManageUi::chip( 'Expired', 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
								} else {
									echo ManageUi::chip( 'On', 'ok' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside.
								}
								?>
							</td>
							<td>
								<a href="<?php echo esc_url( add_query_arg( 'edit', $pz_c['id'], $pz_base ) . '#top' ); ?>"><?php esc_html_e( 'Edit', 'pazhamei-core' ); ?></a>
								<?php
								echo ManageUi::form( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
									'manage/coupons',
									$pz_c['enabled'] ? 'disable' : 'enable',
									'<input type="hidden" name="id" value="' . esc_attr( (string) $pz_c['id'] ) . '">',
									$pz_c['enabled'] ? __( 'Disable', 'pazhamei-core' ) : __( 'Enable', 'pazhamei-core' ),
									array( 'class' => 'pz-m-form--inline' )
								);
								?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>
</div>
