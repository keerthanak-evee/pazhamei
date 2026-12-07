<?php
/**
 * SupportService: the owner's replies to support tickets (Phase 8a).
 *
 * - reply(): adds the owner's message, sets the ticket to "answered" (or
 *   "closed" when asked), and fires the ticket-reply notification once,
 *   with that ticket's customer as the only recipient.
 * - set_status(): open, answered or closed, without a message.
 *
 * The customer sees replies on /account/support (they come back with their
 * own tickets only). The notification is the `pz_ticket_replied` action on
 * the live site (Emails\Boot sends the "ticket reply" email, once per reply).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Domain\TicketInput;
use Pazhamei\Repositories\Contracts\SupportStore;
use Pazhamei\Repositories\SupportDbStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ticket replies.
 */
final class SupportService {

	/** Longest reply kept. */
	public const MAX_REPLY = 5000;

	/** Author role stored on the owner's messages. */
	public const STAFF = 'staff';

	private SupportStore $store;

	/** @var callable(int, int, string, string): void Notify (customer, ticket, subject, reply). */
	private $notify;

	/** @var callable(): string Current IST time 'Y-m-d H:i:s'. */
	private $now;

	/**
	 * Constructor.
	 *
	 * @param SupportStore $store  Tickets.
	 * @param callable     $notify fn( int $customer, int $ticket, string $subject, string $reply ).
	 * @param callable     $now    fn(): string, IST 'Y-m-d H:i:s'.
	 */
	public function __construct( SupportStore $store, callable $notify, callable $now ) {
		$this->store  = $store;
		$this->notify = $notify;
		$this->now    = $now;
	}

	/**
	 * The live service: MySQL, the pz_ticket_replied action and the real clock.
	 */
	public static function live(): self {
		return new self(
			new SupportDbStore(),
			static function ( int $customer, int $ticket, string $subject, string $reply ): void {
				do_action( 'pz_ticket_replied', $customer, $ticket, $subject, $reply );
			},
			static fn(): string => Engine::live()->stamp()
		);
	}

	/**
	 * Reply to a ticket.
	 *
	 * @param int    $ticket_id Ticket.
	 * @param int    $staff_id  The owner's user ID.
	 * @param string $body      Reply text.
	 * @param bool   $close     Close the ticket with this reply.
	 * @return int Message ID.
	 * @throws RuleViolation For a missing ticket or an empty reply.
	 */
	public function reply( int $ticket_id, int $staff_id, string $body, bool $close = false ): int {
		$ticket = $this->store->find( $ticket_id );
		if ( ! $ticket ) {
			throw new RuleViolation( 'support', 'That ticket no longer exists.' );
		}
		$body = trim( $body );
		if ( '' === $body ) {
			throw new RuleViolation( 'support', 'Write a reply first.' );
		}
		if ( mb_strlen( $body ) > self::MAX_REPLY ) {
			throw new RuleViolation( 'support', 'Please keep the reply under ' . self::MAX_REPLY . ' characters.' );
		}

		$now = ( $this->now )();
		$id  = $this->store->add_message( $ticket_id, $staff_id, self::STAFF, $body, $now );
		$this->store->set_status( $ticket_id, $close ? 'closed' : 'answered', $now );
		( $this->notify )( (int) $ticket['customer_id'], $ticket_id, self::subject( $ticket ), $body );
		return $id;
	}

	/**
	 * Change a ticket's status.
	 *
	 * @param int    $ticket_id Ticket.
	 * @param string $status    open, answered or closed.
	 * @throws RuleViolation For a missing ticket or an unknown status.
	 */
	public function set_status( int $ticket_id, string $status ): void {
		if ( ! isset( TicketInput::STATUSES[ $status ] ) ) {
			throw new RuleViolation( 'support', 'Unknown status.' );
		}
		if ( ! $this->store->find( $ticket_id ) ) {
			throw new RuleViolation( 'support', 'That ticket no longer exists.' );
		}
		$this->store->set_status( $ticket_id, $status, ( $this->now )() );
	}

	/**
	 * A ticket's subject line, e.g. "Delivery · Tue 8 Dec 2026".
	 *
	 * @param array<string, mixed> $ticket Ticket row.
	 */
	public static function subject( array $ticket ): string {
		$topic = TicketInput::TOPICS[ (string) ( $ticket['topic'] ?? '' ) ] ?? 'Support';
		$date  = (string) ( $ticket['about_date'] ?? '' );
		return Dates::is_valid( $date ) ? $topic . ' · ' . Dates::weekday_name( $date ) . ' ' . Dates::display( $date ) : $topic;
	}
}
