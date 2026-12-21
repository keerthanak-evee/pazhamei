<?php
/**
 * Front end of the pz/manage-areas block: /manage/areas.
 *
 * The pincodes we deliver to: area name, delivery charge per day and whether
 * the pincode is active, with how many customers and open packs each one
 * has. Add or change an area (?edit=<pincode> fills the form), turn one off
 * or on, import a CSV or export one. Areas are never deleted: old orders
 * name them.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Money;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\ManageAreas;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin Delivery areas screen shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() || ! current_user_can( 'pz_manage_settings' ) ) {
	return;
}

ManageUi::boot();
$pz_base  = home_url( '/manage/areas/' );
$pz_areas = ManageAreas::all();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which area to fill into the form.
$pz_edit_pin = isset( $_GET['edit'] ) ? preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_GET['edit'] ) ) ) : '';
$pz_edit     = array( 'pincode' => '', 'area' => '', 'charge' => '', 'active' => true );
foreach ( $pz_areas as $pz_a ) {
	if ( $pz_a['pincode'] === $pz_edit_pin ) {
		$pz_edit = array( 'pincode' => $pz_a['pincode'], 'area' => $pz_a['area'], 'charge' => (string) $pz_a['charge_per_day'], 'active' => (bool) $pz_a['active'] );
	}
}
$pz_form = ManageUi::field( 'pincode', __( 'Pincode', 'pazhamei-core' ), '<input type="text" name="pincode" inputmode="numeric" pattern="[1-9][0-9]{5}" maxlength="6" required value="' . esc_attr( $pz_edit['pincode'] ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ManageUi::field( 'area', __( 'Area name', 'pazhamei-core' ), '<input type="text" name="area" maxlength="100" required value="' . esc_attr( $pz_edit['area'] ) . '" placeholder="Porur">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. ManageUi::field( 'charge_per_day', __( 'Delivery charge per day (₹, 0 = free)', 'pazhamei-core' ), '<input type="number" name="charge_per_day" min="0" max="1000" step="1" required value="' . esc_attr( '' === $pz_edit['charge'] ? '0' : $pz_edit['charge'] ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	. '<label class="pz-m-field"><span><input type="checkbox" name="active" value="1"' . checked( $pz_edit['active'], true, false ) . '> ' . esc_html__( 'We deliver here now', 'pazhamei-core' ) . '</span></label>'
	. '<small class="pz-m-hint">' . esc_html__( 'Saving a pincode that is already in the list updates it. The delivery charge is charged once per day per order: charge per day × plan days.', 'pazhamei-core' ) . '</small>';
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-areas pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>

	<?php if ( ! $pz_areas ) : ?>
		<ul class="pz-m-alerts"><li class="is-warn"><?php esc_html_e( 'No delivery areas yet. Checkout refuses every pincode until you add one.', 'pazhamei-core' ); ?></li></ul>
	<?php endif; ?>

	<section class="pz-m-card">
		<h2><?php echo esc_html( '' !== $pz_edit['pincode'] ? __( 'Edit an area', 'pazhamei-core' ) : __( 'Add an area', 'pazhamei-core' ) ); ?></h2>
		<?php echo ManageUi::form( 'manage/areas', 'save', $pz_form, __( 'Save area', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
		<?php if ( '' !== $pz_edit['pincode'] ) : ?>
			<p><a href="<?php echo esc_url( $pz_base ); ?>"><?php esc_html_e( 'Cancel editing', 'pazhamei-core' ); ?></a></p>
		<?php endif; ?>
	</section>

	<section class="pz-m-card">
		<h2><?php echo esc_html( sprintf( /* translators: %d: number of areas */ __( 'Areas (%d)', 'pazhamei-core' ), count( $pz_areas ) ) ); ?></h2>
		<?php if ( $pz_areas ) : ?>
			<div class="pz-m-scroll">
				<table class="pz-m-table">
					<thead><tr>
						<th><?php esc_html_e( 'Pincode', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Area', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Charge a day', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Customers', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Open packs', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'pazhamei-core' ); ?></th>
						<th></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $pz_areas as $pz_a ) : ?>
						<tr>
							<td><?php echo esc_html( $pz_a['pincode'] ); ?></td>
							<td><?php echo esc_html( $pz_a['area'] ); ?></td>
							<td><?php echo esc_html( Money::rupees( (float) $pz_a['charge_per_day'] ) ); ?></td>
							<td><?php echo esc_html( (string) $pz_a['customers'] ); ?></td>
							<td><?php echo esc_html( (string) $pz_a['packs'] ); ?></td>
							<td><?php echo ManageUi::chip( $pz_a['active'] ? 'Active' : 'Off', $pz_a['active'] ? 'ok' : 'mute' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
							<td>
								<a href="<?php echo esc_url( add_query_arg( 'edit', $pz_a['pincode'], $pz_base ) ); ?>"><?php esc_html_e( 'Edit', 'pazhamei-core' ); ?></a>
								<?php
								echo ManageUi::form( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
									'manage/areas',
									$pz_a['active'] ? 'off' : 'on',
									'<input type="hidden" name="pincode" value="' . esc_attr( $pz_a['pincode'] ) . '">',
									$pz_a['active'] ? __( 'Turn off', 'pazhamei-core' ) : __( 'Turn on', 'pazhamei-core' ),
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

	<section class="pz-m-card">
		<h2><?php esc_html_e( 'Import or export (CSV)', 'pazhamei-core' ); ?></h2>
		<p class="pz-m-intro"><?php esc_html_e( 'Columns: pincode, area, charge_per_day, active (yes or no). Importing adds new pincodes and updates existing ones; lines with mistakes are skipped and listed. Nothing is deleted.', 'pazhamei-core' ); ?></p>
		<?php echo ManageUi::form( 'manage/areas', 'import', ManageUi::field( 'csv', __( 'CSV file (up to 512 KB)', 'pazhamei-core' ), '<input type="file" name="csv" accept=".csv,text/csv" required>' ), __( 'Import CSV', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
		<p><?php echo ManageUi::download( 'manage/areas/export', 'pazhamei-delivery-areas.csv', __( 'Export CSV', 'pazhamei-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?></p>
	</section>
</div>
