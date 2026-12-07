<?php
/**
 * SupportPage: "Pazhamei → Support" in wp-admin (the owner only).
 *
 * - A list of tickets, newest activity first, filtered by status
 *   (Open / Answered / Closed / All).
 * - A ticket: the customer, topic and date, the whole thread, a reply box
 *   ("Send reply" or "Send and close") and a status change.
 * A reply fires the ticket-reply email to that customer (once) and shows
 * in their /account/support. Rules: Services\SupportService.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Domain\TicketInput;
use Pazhamei\Repositories\SupportRepository;
use Pazhamei\Services\SupportService;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Support tickets screen.
 */
final class SupportPage {

	/** Page slug. */
	public const SLUG = 'pazhamei-support';

	/** admin-post.php actions. */
	private const REPLY  = 'pz_support_reply';
	private const STATUS = 'pz_support_status';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 22 );
		add_action( 'admin_post_' . self::REPLY, array( self::class, 'reply' ) );
		add_action( 'admin_post_' . self::STATUS, array( self::class, 'status' ) );
	}

	/**
	 * Submenu item, with the number of open tickets.
	 */
	public static function menu(): void {
		if ( ! AdminUi::allowed() ) {
			return;
		}
		$open  = SupportRepository::counts()['open'] ?? 0;
		$title = 'Support' . ( $open > 0 ? ' <span class="awaiting-mod">' . (int) $open . '</span>' : '' );
		add_submenu_page( EnquiriesPage::SLUG, 'Support', $title, AdminUi::CAP, self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Send a reply.
	 */
	public static function reply(): void {
		AdminUi::require_access();
		check_admin_referer( self::REPLY );
		$ticket = (int) AdminUi::post( 'ticket' );
		try {
			SupportService::live()->reply( $ticket, get_current_user_id(), AdminUi::post( 'body' ), '' !== AdminUi::post( 'close' ) );
		} catch ( RuleViolation $violation ) {
			AdminUi::back( self::SLUG, array( 'ticket' => $ticket ), '', $violation->getMessage() );
		} catch ( Throwable $error ) {
			AdminUi::back( self::SLUG, array( 'ticket' => $ticket ), '', 'That did not work: ' . $error->getMessage() );
		}
		AdminUi::back( self::SLUG, array( 'ticket' => $ticket ), 'Reply sent. The customer gets an email and sees it on their Support page.' );
	}

	/**
	 * Change the status.
	 */
	public static function status(): void {
		AdminUi::require_access();
		check_admin_referer( self::STATUS );
		$ticket = (int) AdminUi::post( 'ticket' );
		$status = AdminUi::post( 'status' );
		try {
			SupportService::live()->set_status( $ticket, $status );
		} catch ( RuleViolation $violation ) {
			AdminUi::back( self::SLUG, array( 'ticket' => $ticket ), '', $violation->getMessage() );
		}
		AdminUi::back( self::SLUG, array( 'ticket' => $ticket ), 'Status changed to ' . strtolower( TicketInput::STATUSES[ $status ] ?? $status ) . '.' );
	}

	/**
	 * Draw the list or one ticket.
	 */
	public static function render(): void {
		AdminUi::require_access();
		$ticket_id = (int) AdminUi::get( 'ticket' );
		if ( $ticket_id > 0 ) {
			self::render_ticket( $ticket_id );
			return;
		}

		$status = AdminUi::get( 'status' );
		$status = isset( TicketInput::STATUSES[ $status ] ) || 'all' === $status ? $status : 'open';
		$counts = SupportRepository::counts();
		$rows   = SupportRepository::list_tickets( 'all' === $status ? '' : $status );
		?>
		<div class="wrap">
			<h1>Support</h1>
			<?php AdminUi::notices(); ?>
			<ul class="subsubsub">
				<?php
				$links = array();
				foreach ( TicketInput::STATUSES + array( 'all' => 'All' ) as $key => $label ) {
					$count   = 'all' === $key ? array_sum( $counts ) : ( $counts[ $key ] ?? 0 );
					$links[] = '<li><a href="' . esc_url( AdminUi::url( self::SLUG, array( 'status' => $key ) ) ) . '"' . ( $key === $status ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . ' <span class="count">(' . (int) $count . ')</span></a>';
				}
				echo implode( ' |</li>', $links ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
				?>
			</ul>
			<table class="widefat striped" style="clear:both;max-width:1100px">
				<thead><tr><th>#</th><th>Customer</th><th>Topic</th><th>Status</th><th>Messages</th><th>Last activity</th></tr></thead>
				<tbody>
					<?php if ( ! $rows ) : ?>
						<tr><td colspan="6">No tickets here.</td></tr>
					<?php endif; ?>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><a href="<?php echo esc_url( AdminUi::url( self::SLUG, array( 'ticket' => $row['id'] ) ) ); ?>"><strong>#<?php echo esc_html( (string) $row['id'] ); ?></strong></a></td>
							<td><?php echo esc_html( self::customer( (int) $row['customer_id'] ) ); ?></td>
							<td><a href="<?php echo esc_url( AdminUi::url( self::SLUG, array( 'ticket' => $row['id'] ) ) ); ?>"><?php echo esc_html( SupportService::subject( $row ) ); ?></a></td>
							<td><?php echo esc_html( TicketInput::STATUSES[ $row['status'] ] ?? (string) $row['status'] ); ?></td>
							<td><?php echo esc_html( (string) $row['message_count'] ); ?></td>
							<td><?php echo esc_html( self::when( (string) $row['updated_at'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * One ticket with its thread and the reply form.
	 *
	 * @param int $ticket_id Ticket.
	 */
	private static function render_ticket( int $ticket_id ): void {
		$ticket = SupportRepository::find( $ticket_id );
		?>
		<div class="wrap">
			<p><a href="<?php echo esc_url( AdminUi::url( self::SLUG ) ); ?>">← All tickets</a></p>
			<?php AdminUi::notices(); ?>
			<?php if ( ! $ticket ) : ?>
				<p>That ticket no longer exists.</p></div>
				<?php
				return;
			endif;
			?>
			<h1>#<?php echo esc_html( (string) $ticket['id'] . ' · ' . SupportService::subject( $ticket ) ); ?></h1>
			<p>
				<strong><?php echo esc_html( self::customer( (int) $ticket['customer_id'] ) ); ?></strong> ·
				Status: <strong><?php echo esc_html( TicketInput::STATUSES[ $ticket['status'] ] ?? (string) $ticket['status'] ); ?></strong> ·
				Raised <?php echo esc_html( self::when( (string) $ticket['created_at'] ) ); ?>
			</p>

			<div style="max-width:760px">
				<?php foreach ( $ticket['messages'] as $message ) : ?>
					<?php $staff = 'customer' !== $message['author_role']; ?>
					<div style="margin:0 0 12px <?php echo $staff ? '48px' : '0'; ?>;padding:12px 14px;border:1px solid #dcdcde;border-radius:8px;background:<?php echo $staff ? '#f0f6fc' : '#fff'; ?>">
						<p style="margin:0 0 6px;color:#50575e">
							<strong><?php echo esc_html( $staff ? 'Pazhamei (' . AdminUi::name( (int) $message['author_id'] ) . ')' : 'Customer' ); ?></strong>
							· <?php echo esc_html( self::when( (string) $message['created_at'] ) ); ?>
						</p>
						<div><?php echo nl2br( esc_html( (string) $message['body'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped, then line breaks added. ?></div>
					</div>
				<?php endforeach; ?>

				<h2>Reply</h2>
				<?php AdminUi::form_open( self::REPLY, array( 'ticket' => $ticket_id ) ); ?>
					<p><label for="pz-reply" class="screen-reader-text">Reply</label>
						<textarea name="body" id="pz-reply" rows="6" style="width:100%" maxlength="<?php echo esc_attr( (string) SupportService::MAX_REPLY ); ?>" required></textarea></p>
					<p class="description">The customer gets this by email and sees it on their Support page, signed “Pazhamei kitchen”.</p>
					<p>
						<button class="button button-primary">Send reply</button>
						<button class="button" name="close" value="1">Send and close</button>
					</p>
				</form>

				<h2>Status</h2>
				<?php AdminUi::form_open( self::STATUS, array( 'ticket' => $ticket_id ) ); ?>
					<p>
						<label for="pz-status" class="screen-reader-text">Status</label>
						<select name="status" id="pz-status">
							<?php foreach ( TicketInput::STATUSES as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"<?php selected( $ticket['status'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<button class="button">Change status</button>
					</p>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * "Name (email)" for a customer.
	 *
	 * @param int $customer_id Customer.
	 */
	private static function customer( int $customer_id ): string {
		$user = get_userdata( $customer_id );
		return $user ? $user->display_name . ' (' . $user->user_email . ')' : 'Customer #' . $customer_id;
	}

	/**
	 * A stored IST time as "Tue 8 Dec 2026, 11:05".
	 *
	 * @param string $stamp 'Y-m-d H:i:s' IST.
	 */
	private static function when( string $stamp ): string {
		$date = substr( $stamp, 0, 10 );
		return Dates::is_valid( $date ) ? Dates::weekday_name( $date ) . ' ' . Dates::display( $date ) . ', ' . substr( $stamp, 11, 5 ) : $stamp;
	}
}
