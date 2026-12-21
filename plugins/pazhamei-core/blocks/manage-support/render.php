<?php
/**
 * Front end of the pz/manage-support block: /manage/support.
 *
 * Customer messages. The list is filtered by status (open tickets are the
 * unread ones: waiting for a reply); ?ticket=<id> opens the thread with a
 * reply box ("Send and close" is a tick) and a manual status change. A reply
 * emails the customer and shows on their Support page.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Domain\TicketInput;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\ManageSupport;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin Support screen shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() ) {
	return;
}

ManageUi::boot();
$pz_base = home_url( '/manage/support/' );
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only; replies go through the REST route with a nonce.
$pz_ticket_id = isset( $_GET['ticket'] ) ? absint( wp_unslash( $_GET['ticket'] ) ) : 0;
$pz_status    = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'open';
// phpcs:enable
$pz_status = isset( TicketInput::STATUSES[ $pz_status ] ) || 'all' === $pz_status ? $pz_status : 'open';
$pz_chip   = array( 'open' => 'warn', 'answered' => 'ok', 'closed' => 'mute' );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-support pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>
	<?php
	$pz_ticket = $pz_ticket_id > 0 ? ManageSupport::ticket( $pz_ticket_id ) : null;
	if ( $pz_ticket ) :
		$pz_reply = '<input type="hidden" name="ticket" value="' . esc_attr( (string) $pz_ticket['id'] ) . '">'
			. ManageUi::field( 'body', __( 'Your reply (the customer is emailed)', 'pazhamei-core' ), '<textarea name="body" rows="5" minlength="' . (int) TicketInput::MIN_MESSAGE . '" maxlength="' . (int) TicketInput::MAX_MESSAGE . '" required></textarea>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
			. '<label class="pz-m-field"><span><input type="checkbox" name="close" value="1"> ' . esc_html__( 'Send and close the ticket', 'pazhamei-core' ) . '</span></label>';
		$pz_opts = '';
		foreach ( TicketInput::STATUSES as $pz_key => $pz_label ) {
			$pz_opts .= '<option value="' . esc_attr( $pz_key ) . '"' . selected( $pz_ticket['status'], $pz_key, false ) . '>' . esc_html( $pz_label ) . '</option>';
		}
		$pz_state = '<input type="hidden" name="ticket" value="' . esc_attr( (string) $pz_ticket['id'] ) . '">' . ManageUi::field( 'status', __( 'Status', 'pazhamei-core' ), '<select name="status">' . $pz_opts . '</select>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
		?>
		<p><a href="<?php echo esc_url( $pz_base ); ?>"><?php esc_html_e( 'Back to all tickets', 'pazhamei-core' ); ?></a></p>
		<section class="pz-m-card">
			<div class="pz-m-head">
				<h2><?php echo esc_html( '#' . $pz_ticket['id'] . ' · ' . $pz_ticket['subject'] ); ?></h2>
				<?php echo ManageUi::chip( $pz_ticket['label'], $pz_chip[ $pz_ticket['status'] ] ?? 'mute' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
			</div>
			<p class="pz-m-sub" style="margin:0 0 12px"><a href="<?php echo esc_url( add_query_arg( 'c', $pz_ticket['customer'], home_url( '/manage/customers/' ) ) ); ?>"><?php echo esc_html( $pz_ticket['name'] ); ?></a></p>
			<?php foreach ( $pz_ticket['messages'] as $pz_msg ) : ?>
				<div class="pz-m-card" style="margin-bottom:10px;<?php echo $pz_msg['mine'] ? 'background:#f3f8f1' : ''; ?>">
					<strong><?php echo esc_html( $pz_msg['who'] ); ?></strong> <small><?php echo esc_html( $pz_msg['when'] ); ?></small>
					<p style="margin:6px 0 0"><?php echo nl2br( esc_html( $pz_msg['body'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped, then line breaks added. ?></p>
				</div>
			<?php endforeach; ?>
		</section>
		<section class="pz-m-card">
			<h2><?php esc_html_e( 'Reply', 'pazhamei-core' ); ?></h2>
			<?php echo ManageUi::form( 'manage/support', 'reply', $pz_reply, __( 'Send reply', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
		</section>
		<section class="pz-m-card">
			<h2><?php esc_html_e( 'Change status', 'pazhamei-core' ); ?></h2>
			<?php echo ManageUi::form( 'manage/support', 'status', $pz_state, __( 'Save status', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
		</section>
		<?php
	else :
		$pz_counts = ManageSupport::counts();
		$pz_rows   = ManageSupport::list( 'all' === $pz_status ? '' : $pz_status );
		?>
		<ul class="pz-m-tabs" aria-label="<?php esc_attr_e( 'Status', 'pazhamei-core' ); ?>">
			<?php foreach ( TicketInput::STATUSES + array( 'all' => 'All' ) as $pz_key => $pz_label ) : ?>
				<li><a href="<?php echo esc_url( add_query_arg( 'status', $pz_key, $pz_base ) ); ?>"<?php echo $pz_key === $pz_status ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $pz_label . ' (' . ( 'all' === $pz_key ? array_sum( $pz_counts ) : ( $pz_counts[ $pz_key ] ?? 0 ) ) . ')' ); ?></a></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( ! $pz_rows ) : ?>
			<div class="pz-m-card"><p class="pz-m-empty"><?php esc_html_e( 'No tickets here.', 'pazhamei-core' ); ?></p></div>
		<?php endif; ?>
		<ul class="pz-m-people">
			<?php foreach ( $pz_rows as $pz_row ) : ?>
				<li class="pz-m-person">
					<div>
						<strong><a href="<?php echo esc_url( add_query_arg( 'ticket', $pz_row['id'], $pz_base ) ); ?>"><?php echo esc_html( '#' . $pz_row['id'] . ' · ' . $pz_row['subject'] ); ?></a></strong>
						<?php echo ManageUi::chip( $pz_row['label'], $pz_chip[ $pz_row['status'] ] ?? 'mute' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
					</div>
					<div><a href="<?php echo esc_url( add_query_arg( 'c', $pz_row['customer'], home_url( '/manage/customers/' ) ) ); ?>"><?php echo esc_html( $pz_row['name'] ); ?></a></div>
					<div><?php echo esc_html( $pz_row['messages'] . ( 1 === $pz_row['messages'] ? ' message' : ' messages' ) ); ?><small><?php echo esc_html( $pz_row['updated'] ); ?></small></div>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
