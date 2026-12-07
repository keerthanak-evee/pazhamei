<?php
/**
 * SupportStore: support tickets and their messages
 * (wp_pz_support_tickets, wp_pz_support_messages).
 *
 * The live site uses Repositories\SupportDbStore; tests use an in-memory copy.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Repositories\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Storage for support tickets.
 */
interface SupportStore {

	/**
	 * One ticket with its messages (oldest first), or null.
	 *
	 * @param int $ticket_id Ticket ID.
	 * @return array<string, mixed>|null id, customer_id, topic, about_date, status, created_at, updated_at, messages.
	 */
	public function find( int $ticket_id ): ?array;

	/**
	 * A customer's tickets, newest first, each with its messages.
	 *
	 * @param int $customer_id Customer.
	 * @return array<int, array<string, mixed>>
	 */
	public function for_customer( int $customer_id ): array;

	/**
	 * Add a message to a ticket.
	 *
	 * @param int    $ticket_id   Ticket.
	 * @param int    $author_id   User ID.
	 * @param string $author_role 'customer' or 'staff'.
	 * @param string $body        Text.
	 * @param string $now         'Y-m-d H:i:s' IST.
	 * @return int Message ID.
	 */
	public function add_message( int $ticket_id, int $author_id, string $author_role, string $body, string $now ): int;

	/**
	 * Change a ticket's status.
	 *
	 * @param int    $ticket_id Ticket.
	 * @param string $status    open, answered or closed.
	 * @param string $now       'Y-m-d H:i:s' IST.
	 */
	public function set_status( int $ticket_id, string $status, string $now ): void;
}
