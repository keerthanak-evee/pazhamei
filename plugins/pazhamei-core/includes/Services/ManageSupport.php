<?php
/**
 * ManageSupport: the Support screen of /manage.
 *
 * Customer messages and the replies to them. A reply (through SupportService,
 * so the customer gets the same email as before) can close the ticket; the
 * status can also be changed by hand. "Waiting" is the number of open
 * tickets: customer messages nobody has answered yet.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Domain\TicketInput;
use Pazhamei\Repositories\SupportRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tickets for the admin portal.
 */
final class ManageSupport {

	/**
	 * Tickets for a status, newest activity first, with the customer's name.
	 *
	 * @param string $status open, answered, closed or '' for all.
	 * @return array<int, array<string, mixed>>
	 */
	public static function list( string $status ): array {
		$out = array();
		foreach ( SupportRepository::list_tickets( isset( TicketInput::STATUSES[ $status ] ) ? $status : '' ) as $row ) {
			$user  = get_userdata( (int) $row['customer_id'] );
			$out[] = array(
				'id'       => (int) $row['id'],
				'customer' => (int) $row['customer_id'],
				'name'     => $user ? $user->display_name : 'Customer #' . (int) $row['customer_id'],
				'subject'  => SupportService::subject( $row ),
				'status'   => (string) $row['status'],
				'label'    => TicketInput::STATUSES[ $row['status'] ] ?? (string) $row['status'],
				'messages' => (int) $row['message_count'],
				'updated'  => self::when( (string) $row['updated_at'] ),
			);
		}
		return $out;
	}

	/**
	 * Ticket counts by status.
	 *
	 * @return array<string, int>
	 */
	public static function counts(): array {
		return SupportRepository::counts();
	}

	/**
	 * One ticket with its thread, or null.
	 *
	 * @param int $id Ticket.
	 * @return array<string, mixed>|null
	 */
	public static function ticket( int $id ): ?array {
		$ticket = SupportRepository::find( $id );
		if ( ! $ticket ) {
			return null;
		}
		$user     = get_userdata( (int) $ticket['customer_id'] );
		$messages = array();
		foreach ( (array) $ticket['messages'] as $message ) {
			$author     = 'customer' === $message['author_role'] ? $user : get_userdata( (int) $message['author_id'] );
			$messages[] = array(
				'mine'   => 'customer' !== $message['author_role'],
				'who'    => 'customer' === $message['author_role'] ? ( $user ? $user->display_name : 'Customer' ) : ( $author ? $author->display_name : 'Pazhamei' ),
				'body'   => (string) $message['body'],
				'when'   => self::when( (string) $message['created_at'] ),
			);
		}
		return array(
			'id'       => (int) $ticket['id'],
			'customer' => (int) $ticket['customer_id'],
			'name'     => $user ? $user->display_name : 'Customer #' . (int) $ticket['customer_id'],
			'subject'  => SupportService::subject( $ticket ),
			'status'   => (string) $ticket['status'],
			'label'    => TicketInput::STATUSES[ $ticket['status'] ] ?? (string) $ticket['status'],
			'messages' => $messages,
		);
	}

	/**
	 * Reply to a ticket (the customer is emailed), optionally closing it.
	 *
	 * @param int    $ticket Ticket.
	 * @param string $body   Reply text.
	 * @param bool   $close  Close the ticket with this reply.
	 * @param Actor  $actor  The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation For a missing ticket or an empty reply.
	 */
	public static function reply( int $ticket, string $body, bool $close, Actor $actor ): string {
		SupportService::live()->reply( $ticket, $actor->id, $body, $close );
		Engine::live()->log( 'ticket', $ticket, $close ? 'ticket_replied_closed' : 'ticket_replied', null, null, $actor );
		return 'Reply sent. The customer gets an email and sees it on their Support page.';
	}

	/**
	 * Change a ticket's status by hand.
	 *
	 * @param int    $ticket Ticket.
	 * @param string $status open, answered or closed.
	 * @param Actor  $actor  The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation For a missing ticket or an unknown status.
	 */
	public static function set_status( int $ticket, string $status, Actor $actor ): string {
		$before = SupportRepository::find( $ticket );
		SupportService::live()->set_status( $ticket, $status );
		Engine::live()->log( 'ticket', $ticket, 'ticket_status_changed', array( 'status' => $before ? $before['status'] : '' ), array( 'status' => $status ), $actor );
		return 'Status changed to ' . strtolower( TicketInput::STATUSES[ $status ] ?? $status ) . '.';
	}

	/**
	 * "21 Dec 2026, 14:05" from a stored IST time.
	 *
	 * @param string $stamp Y-m-d H:i:s.
	 */
	private static function when( string $stamp ): string {
		return strlen( $stamp ) >= 16 ? Dates::display( substr( $stamp, 0, 10 ) ) . ', ' . substr( $stamp, 11, 5 ) : '';
	}
}
