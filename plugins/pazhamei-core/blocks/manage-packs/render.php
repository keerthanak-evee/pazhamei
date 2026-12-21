<?php
/**
 * Front end of the pz/manage-packs block: /manage/subscriptions ("Packs").
 *
 * Every pack with filters (status, meal type, plan, customer search). Each row
 * links to that customer's Packs tab, where the actions are. Read only.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\Plans;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Repositories\SubscriptionRepository;
use Pazhamei\Services\DashboardView;
use Pazhamei\Services\ManageCustomers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin pack list shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() ) {
	return;
}

ManageUi::boot();
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list.
$pz_filters = array(
	'status'    => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '',
	'meal_type' => isset( $_GET['meal_type'] ) ? sanitize_text_field( wp_unslash( $_GET['meal_type'] ) ) : '',
	'plan_code' => isset( $_GET['plan_code'] ) ? sanitize_text_field( wp_unslash( $_GET['plan_code'] ) ) : '',
);
$pz_q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
// phpcs:enable
$pz_search = $pz_filters;
if ( '' !== $pz_q ) {
	$pz_search['customer_ids'] = ManageCustomers::search_ids( $pz_q );
}
$pz_limit = 200;
$pz_packs = SubscriptionRepository::search( $pz_search, $pz_limit );

$pz_statuses = array(
	'active'    => 'Active',
	'paused'    => 'Paused',
	'queued'    => 'Queued',
	'completed' => 'Completed',
	'cancelled' => 'Cancelled',
	'refunded'  => 'Refunded',
);
$pz_chip     = array( 'active' => 'ok', 'paused' => 'warn', 'queued' => 'warn', 'cancelled' => 'bad', 'refunded' => 'bad' );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-packs pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>
	<p class="pz-m-intro"><?php esc_html_e( 'All packs. Open a customer to skip, pause, credit, add days, change meal type or cancel.', 'pazhamei-core' ); ?></p>

	<form class="pz-m-search" method="get" action="<?php echo esc_url( home_url( '/manage/subscriptions/' ) ); ?>">
		<select name="status" aria-label="<?php esc_attr_e( 'Status', 'pazhamei-core' ); ?>">
			<option value=""><?php esc_html_e( 'All statuses', 'pazhamei-core' ); ?></option>
			<?php foreach ( $pz_statuses as $pz_code => $pz_label ) : ?>
				<option value="<?php echo esc_attr( $pz_code ); ?>" <?php selected( $pz_filters['status'], $pz_code ); ?>><?php echo esc_html( $pz_label ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="meal_type" aria-label="<?php esc_attr_e( 'Meal type', 'pazhamei-core' ); ?>">
			<option value=""><?php esc_html_e( 'All meal types', 'pazhamei-core' ); ?></option>
			<?php foreach ( Plans::MEAL_TYPES as $pz_code => $pz_label ) : ?>
				<option value="<?php echo esc_attr( $pz_code ); ?>" <?php selected( $pz_filters['meal_type'], $pz_code ); ?>><?php echo esc_html( $pz_label ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="plan_code" aria-label="<?php esc_attr_e( 'Plan', 'pazhamei-core' ); ?>">
			<option value=""><?php esc_html_e( 'All plans', 'pazhamei-core' ); ?></option>
			<?php foreach ( array( 'TRIAL' => 'Trial', 'D6' => '6-day', 'D26' => '26-day' ) as $pz_code => $pz_label ) : ?>
				<option value="<?php echo esc_attr( $pz_code ); ?>" <?php selected( $pz_filters['plan_code'], $pz_code ); ?>><?php echo esc_html( $pz_label ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="search" name="q" value="<?php echo esc_attr( $pz_q ); ?>" placeholder="<?php esc_attr_e( 'Customer name, email, mobile or number', 'pazhamei-core' ); ?>" aria-label="<?php esc_attr_e( 'Search customers', 'pazhamei-core' ); ?>">
		<button type="submit" class="pz-m-btn"><?php esc_html_e( 'Filter', 'pazhamei-core' ); ?></button>
	</form>

	<p class="pz-m-sub"><?php echo esc_html( sprintf( /* translators: %d: number of packs */ _n( '%d pack', '%d packs', count( $pz_packs ), 'pazhamei-core' ), count( $pz_packs ) ) . ( count( $pz_packs ) >= $pz_limit ? ' (newest ' . $pz_limit . ' shown)' : '' ) ); ?></p>

	<div class="pz-m-card">
		<?php if ( ! $pz_packs ) : ?>
			<p class="pz-m-empty"><?php esc_html_e( 'No packs match.', 'pazhamei-core' ); ?></p>
		<?php else : ?>
			<div class="pz-m-scroll">
				<table class="pz-m-table">
					<thead><tr>
						<th><?php esc_html_e( 'Pack', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Customer', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Plan', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Start', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'End', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Used', 'pazhamei-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'pazhamei-core' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $pz_packs as $pz_pack ) : ?>
						<?php
						$pz_view = DashboardView::pack( $pz_pack );
						$pz_user = get_userdata( $pz_pack->customer_id );
						?>
						<tr>
							<td><?php echo esc_html( '#' . $pz_pack->id ); ?></td>
							<td><a href="<?php echo esc_url( add_query_arg( array( 'c' => $pz_pack->customer_id, 'tab' => 'packs' ), home_url( '/manage/customers/' ) ) ); ?>"><?php echo esc_html( $pz_user ? $pz_user->display_name : 'Customer #' . $pz_pack->customer_id ); ?></a></td>
							<td><?php echo esc_html( $pz_view['name'] . ' · ' . $pz_view['mealType'] ); ?></td>
							<td><?php echo esc_html( $pz_view['start'] ); ?></td>
							<td><?php echo esc_html( $pz_view['end'] ); ?></td>
							<td><?php echo esc_html( $pz_pack->consumed_meals . ' / ' . $pz_pack->total_meals ); ?></td>
							<td><?php echo ManageUi::chip( $pz_view['statusLabel'], $pz_chip[ $pz_pack->status ] ?? 'mute' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>
