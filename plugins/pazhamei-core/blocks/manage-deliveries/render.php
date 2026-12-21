<?php
/**
 * Front end of the pz/manage-deliveries block: /manage/deliveries.
 *
 * The kitchen's Deliveries list for any date (?date=), with the same
 * statuses (Delivered, Not delivered, Pending, Unconfirmed), an area and
 * status filter, and the admin's own follow-up note for each customer-day
 * (for handling a problem offline). "Needs follow-up" lists the last week's
 * not delivered, unconfirmed and late pending rows. A second tab
 * (?tab=allergies) is the allergy list for the date. Marking deliveries
 * stays a kitchen job. Built for a phone first: one card per customer.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\DeliveryBoard;
use Pazhamei\Domain\Dates;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\Engine;
use Pazhamei\Services\ManageDeliveries;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin Deliveries screen shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() ) {
	return;
}

ManageUi::boot();
$pz_engine = Engine::live();
$pz_today  = $pz_engine->today();
$pz_base   = home_url( '/manage/deliveries/' );
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen; the note form goes through the REST route with a nonce.
$pz_date   = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : '';
$pz_date   = Dates::is_valid( $pz_date ) ? $pz_date : $pz_today;
$pz_tab    = isset( $_GET['tab'] ) && 'allergies' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ? 'allergies' : 'list';
$pz_area   = isset( $_GET['area'] ) ? sanitize_text_field( wp_unslash( $_GET['area'] ) ) : '';
$pz_status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
// phpcs:enable
$pz_link = static function ( array $args = array() ) use ( $pz_base, $pz_date, $pz_tab ): string {
	return esc_url( add_query_arg( array_filter( array_merge( array( 'date' => $pz_date !== Engine::live()->today() ? $pz_date : '', 'tab' => 'list' === $pz_tab ? '' : $pz_tab ), $args ) ), $pz_base ) );
};

/**
 * One row's note: the text, and a small form to add or change it.
 *
 * @param array<string, mixed> $row  Delivery row (with 'note' and 'customerId').
 * @param string               $date Y-m-d the note is for.
 */
$pz_note = static function ( array $row, string $date ): string {
	$fields = '<input type="hidden" name="customer_id" value="' . esc_attr( (string) $row['customerId'] ) . '"><input type="hidden" name="date" value="' . esc_attr( $date ) . '">'
		. ManageUi::field( 'note', __( 'Follow-up note (empty removes it)', 'pazhamei-core' ), '<textarea name="note" rows="3" maxlength="500">' . esc_textarea( (string) $row['note'] ) . '</textarea>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
	$html   = '' !== $row['note'] ? '<p class="pz-m-note"><strong>' . esc_html__( 'Note:', 'pazhamei-core' ) . '</strong> ' . esc_html( $row['note'] ) . '</p>' : '';
	return $html . '<details class="pz-m-act"><summary>' . esc_html( '' !== $row['note'] ? __( 'Edit note', 'pazhamei-core' ) : __( 'Add note', 'pazhamei-core' ) ) . '</summary>'
		. ManageUi::form( 'manage/delivery-note', 'save', $fields, __( 'Save note', 'pazhamei-core' ) ) . '</details>';
};

$pz_chip = array(
	DeliveryBoard::DELIVERED   => 'ok',
	DeliveryBoard::PENDING     => 'warn',
	DeliveryBoard::FAILED      => 'bad',
	DeliveryBoard::UNCONFIRMED => 'mute',
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-deliveries pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>

	<div class="pz-m-head">
		<a class="pz-m-link-btn" href="<?php echo $pz_link( array( 'date' => Dates::add_days( $pz_date, -1 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>"><?php esc_html_e( 'Day before', 'pazhamei-core' ); ?></a>
		<h2><?php echo esc_html( Dates::weekday_name( $pz_date ) . ' ' . Dates::display( $pz_date ) ); ?></h2>
		<a class="pz-m-link-btn" href="<?php echo $pz_link( array( 'date' => Dates::add_days( $pz_date, 1 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?>"><?php esc_html_e( 'Day after', 'pazhamei-core' ); ?></a>
		<?php if ( $pz_date !== $pz_today ) : ?>
			<a class="pz-m-link-btn" href="<?php echo esc_url( $pz_tab === 'list' ? $pz_base : add_query_arg( 'tab', $pz_tab, $pz_base ) ); ?>"><?php esc_html_e( 'Today', 'pazhamei-core' ); ?></a>
		<?php endif; ?>
	</div>
	<form class="pz-m-search" method="get" action="<?php echo esc_url( $pz_base ); ?>">
		<input type="hidden" name="tab" value="<?php echo esc_attr( $pz_tab ); ?>">
		<input type="date" name="date" value="<?php echo esc_attr( $pz_date ); ?>" aria-label="<?php esc_attr_e( 'Date', 'pazhamei-core' ); ?>">
		<button type="submit" class="pz-m-btn"><?php esc_html_e( 'Go to date', 'pazhamei-core' ); ?></button>
	</form>

	<ul class="pz-m-tabs" aria-label="<?php esc_attr_e( 'Deliveries sections', 'pazhamei-core' ); ?>">
		<li><a href="<?php echo esc_url( add_query_arg( array_filter( array( 'date' => $pz_date !== $pz_today ? $pz_date : '' ) ), $pz_base ) ); ?>"<?php echo 'list' === $pz_tab ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Deliveries', 'pazhamei-core' ); ?></a></li>
		<li><a href="<?php echo esc_url( add_query_arg( array_filter( array( 'tab' => 'allergies', 'date' => $pz_date !== $pz_today ? $pz_date : '' ) ), $pz_base ) ); ?>"<?php echo 'allergies' === $pz_tab ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Allergies', 'pazhamei-core' ); ?></a></li>
	</ul>

	<?php if ( 'allergies' === $pz_tab ) : ?>
		<?php $pz_allergies = $pz_engine->kitchen()->allergies( $pz_date ); ?>
		<section class="pz-m-card">
			<h2><?php esc_html_e( 'Allergies and instructions', 'pazhamei-core' ); ?></h2>
			<?php if ( ! $pz_allergies ) : ?>
				<p class="pz-m-empty"><?php esc_html_e( 'No customer on this day has entered allergies or special instructions.', 'pazhamei-core' ); ?></p>
			<?php else : ?>
				<div class="pz-m-scroll">
					<table class="pz-m-table">
						<thead><tr>
							<th><?php esc_html_e( 'Customer', 'pazhamei-core' ); ?></th>
							<th><?php esc_html_e( 'Area', 'pazhamei-core' ); ?></th>
							<th><?php esc_html_e( 'Lunches', 'pazhamei-core' ); ?></th>
							<th><?php esc_html_e( 'Allergies', 'pazhamei-core' ); ?></th>
							<th><?php esc_html_e( 'Instructions', 'pazhamei-core' ); ?></th>
						</tr></thead>
						<tbody>
						<?php foreach ( $pz_allergies as $pz_row ) : ?>
							<tr>
								<td><a href="<?php echo esc_url( add_query_arg( 'c', $pz_row['customer_id'], home_url( '/manage/customers/' ) ) ); ?>"><?php echo esc_html( $pz_row['name'] ); ?></a></td>
								<td><?php echo esc_html( $pz_row['area'] ); ?></td>
								<td><?php echo esc_html( $pz_row['meal_type_label'] ); ?></td>
								<td>
									<?php foreach ( $pz_row['allergens'] as $pz_item ) : ?>
										<?php echo ManageUi::chip( $pz_item['name'] . ( '' !== $pz_item['severity'] ? ' (' . $pz_item['severity'] . ')' : '' ), 'severe' === $pz_item['severity'] ? 'bad' : 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
									<?php endforeach; ?>
								</td>
								<td><?php echo esc_html( '' !== $pz_row['instructions'] ? $pz_row['instructions'] : '—' ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
	<?php else : ?>
		<?php
		$pz_board = ManageDeliveries::board( $pz_engine, $pz_date );
		$pz_rows  = DeliveryBoard::filter( $pz_board['rows'], $pz_area, $pz_status );
		$pz_c     = $pz_board['counts'];
		$pz_follow = ManageDeliveries::follow_up( $pz_engine );
		?>
		<?php if ( $pz_follow ) : ?>
			<section class="pz-m-card">
				<h2><?php esc_html_e( 'Needs follow-up (last 7 days)', 'pazhamei-core' ); ?></h2>
				<ul class="pz-m-people">
					<?php foreach ( $pz_follow as $pz_row ) : ?>
						<li class="pz-m-person">
							<div>
								<strong><a href="<?php echo esc_url( add_query_arg( 'c', $pz_row['customerId'], home_url( '/manage/customers/' ) ) ); ?>"><?php echo esc_html( $pz_row['name'] ); ?></a></strong>
								<?php echo ManageUi::chip( $pz_row['statusLabel'], $pz_chip[ $pz_row['status'] ] ?? 'mute' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
								<small><?php echo esc_html( $pz_row['dateLabel'] . ' · ' . $pz_row['mealLabel'] ); ?></small>
							</div>
							<div><?php echo esc_html( $pz_row['area'] ); ?><small><?php echo esc_html( $pz_row['landmark'] ); ?></small></div>
							<div><?php echo $pz_note( $pz_row, $pz_row['date'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in the closure. ?></div>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<section class="pz-m-card">
			<h2><?php esc_html_e( 'Deliveries', 'pazhamei-core' ); ?></h2>
			<ul class="pz-m-stats" aria-label="<?php esc_attr_e( 'Progress', 'pazhamei-core' ); ?>">
				<li><strong><?php echo esc_html( (string) $pz_c['done'] ); ?></strong> <?php esc_html_e( 'Delivered', 'pazhamei-core' ); ?></li>
				<li><strong><?php echo esc_html( (string) $pz_c['remaining'] ); ?></strong> <?php esc_html_e( 'Pending', 'pazhamei-core' ); ?></li>
				<li><strong><?php echo esc_html( (string) $pz_c['failed'] ); ?></strong> <?php esc_html_e( 'Not delivered', 'pazhamei-core' ); ?></li>
				<li><strong><?php echo esc_html( (string) $pz_c['unconfirmed'] ); ?></strong> <?php esc_html_e( 'Unconfirmed', 'pazhamei-core' ); ?></li>
			</ul>
			<form class="pz-m-search" method="get" action="<?php echo esc_url( $pz_base ); ?>" style="margin-top:14px">
				<input type="hidden" name="date" value="<?php echo esc_attr( $pz_date ); ?>">
				<select name="area" aria-label="<?php esc_attr_e( 'Area', 'pazhamei-core' ); ?>">
					<option value=""><?php esc_html_e( 'All areas', 'pazhamei-core' ); ?></option>
					<?php foreach ( $pz_board['areas'] as $pz_name ) : ?>
						<option value="<?php echo esc_attr( $pz_name ); ?>" <?php selected( $pz_area, $pz_name ); ?>><?php echo esc_html( $pz_name ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="status" aria-label="<?php esc_attr_e( 'Status', 'pazhamei-core' ); ?>">
					<option value=""><?php esc_html_e( 'All statuses', 'pazhamei-core' ); ?></option>
					<?php foreach ( DeliveryBoard::LABELS as $pz_code => $pz_label ) : ?>
						<option value="<?php echo esc_attr( $pz_code ); ?>" <?php selected( $pz_status, $pz_code ); ?>><?php echo esc_html( $pz_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="pz-m-btn"><?php esc_html_e( 'Filter', 'pazhamei-core' ); ?></button>
			</form>

			<?php if ( ! $pz_rows ) : ?>
				<p class="pz-m-empty"><?php echo esc_html( $pz_board['rows'] ? __( 'No customers match these filters.', 'pazhamei-core' ) : __( 'No deliveries on this day (the list is made at the 20:00 lock).', 'pazhamei-core' ) ); ?></p>
			<?php else : ?>
				<ul class="pz-m-people">
					<?php foreach ( $pz_rows as $pz_row ) : ?>
						<li class="pz-m-person">
							<div>
								<strong><a href="<?php echo esc_url( add_query_arg( 'c', $pz_row['customerId'], home_url( '/manage/customers/' ) ) ); ?>"><?php echo esc_html( $pz_row['name'] ); ?></a></strong>
								<?php echo ManageUi::chip( $pz_row['statusLabel'], $pz_chip[ $pz_row['status'] ] ?? 'mute' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
								<?php echo $pz_row['allergy'] ? ManageUi::chip( 'Allergy', 'bad' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
								<small><?php echo esc_html( $pz_row['mealLabel'] ); ?></small>
							</div>
							<div>
								<?php echo esc_html( '' !== $pz_row['area'] ? $pz_row['area'] : '—' ); ?>
								<small><?php echo esc_html( $pz_row['landmark'] ); ?></small>
								<?php if ( '' !== $pz_row['markedAt'] ) : ?><small><?php echo esc_html( 'Marked ' . $pz_row['markedAt'] . ( '' !== $pz_row['markedBy'] ? ' by ' . $pz_row['markedBy'] : '' ) ); ?></small><?php endif; ?>
							</div>
							<div><?php echo $pz_note( $pz_row, $pz_date ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in the closure. ?></div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	<?php endif; ?>
</div>
