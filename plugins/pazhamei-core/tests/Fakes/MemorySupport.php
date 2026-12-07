<?php
/**
 * MemorySupport: an in-memory SupportStore for tests, with the same shapes
 * as the MySQL version (tickets with their messages, oldest first).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests\Fakes;

use Pazhamei\Repositories\Contracts\SupportStore;

/**
 * Tickets in memory.
 */
final class MemorySupport implements SupportStore {

	/** @var array<int, array<string, mixed>> */
	private array $tickets = array();

	/** @var array<int, array<string, mixed>> */
	private array $messages = array();

	/**
	 * Add a ticket with the customer's first message (as the customer would).
	 *
	 * @param int    $customer_id Customer.
	 * @param string $topic       Topic.
	 * @param string $message     First message.
	 * @return int Ticket ID.
	 */
	public function raise( int $customer_id, string $topic, string $message ): int {
		$id                   = count( $this->tickets ) + 1;
		$this->tickets[ $id ] = array(
			'id'          => $id,
			'customer_id' => $customer_id,
			'topic'       => $topic,
			'about_date'  => null,
			'status'      => 'open',
			'created_at'  => '2026-12-08 10:00:00',
			'updated_at'  => '2026-12-08 10:00:00',
		);
		$this->add_message( $id, $customer_id, 'customer', $message, '2026-12-08 10:00:00' );
		return $id;
	}

	public function find( int $ticket_id ): ?array {
		if ( ! isset( $this->tickets[ $ticket_id ] ) ) {
			return null;
		}
		return $this->tickets[ $ticket_id ] + array( 'messages' => $this->messages_of( $ticket_id ) );
	}

	public function for_customer( int $customer_id ): array {
		$out = array();
		foreach ( array_reverse( $this->tickets, true ) as $id => $ticket ) {
			if ( (int) $ticket['customer_id'] === $customer_id ) {
				$out[] = $ticket + array( 'messages' => $this->messages_of( $id ) );
			}
		}
		return $out;
	}

	public function add_message( int $ticket_id, int $author_id, string $author_role, string $body, string $now ): int {
		$id                    = count( $this->messages ) + 1;
		$this->messages[ $id ] = array(
			'id'          => $id,
			'ticket_id'   => $ticket_id,
			'author_id'   => $author_id,
			'author_role' => $author_role,
			'body'        => $body,
			'created_at'  => $now,
		);
		$this->tickets[ $ticket_id ]['updated_at'] = $now;
		return $id;
	}

	public function set_status( int $ticket_id, string $status, string $now ): void {
		$this->tickets[ $ticket_id ]['status']     = $status;
		$this->tickets[ $ticket_id ]['updated_at'] = $now;
	}

	/**
	 * A ticket's messages, oldest first.
	 *
	 * @param int $ticket_id Ticket.
	 * @return array<int, array<string, mixed>>
	 */
	private function messages_of( int $ticket_id ): array {
		return array_values( array_filter( $this->messages, static fn( $m ) => (int) $m['ticket_id'] === $ticket_id ) );
	}
}
