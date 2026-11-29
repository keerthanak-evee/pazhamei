<?php
/**
 * MemorySentLog: in-memory SentLogStore for tests (same UNIQUE key as MySQL).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests\Fakes;

use Pazhamei\Repositories\Contracts\SentLogStore;
use Pazhamei\Repositories\DuplicateKey;

/**
 * Sent log in memory.
 */
final class MemorySentLog implements SentLogStore {

	private MemoryDb $db;

	public function __construct( MemoryDb $db ) {
		$this->db = $db;
	}

	public function claim( string $event, int $customer_id, string $ref, string $now ): bool {
		try {
			$this->db->insert(
				'email_log',
				array(
					'event_key'   => $event,
					'customer_id' => $customer_id,
					'ref'         => $ref,
					'sent_at'     => $now,
				)
			);
			return true;
		} catch ( DuplicateKey $duplicate ) {
			return false;
		}
	}

	public function release( string $event, int $customer_id, string $ref ): void {
		foreach ( $this->db->rows( 'email_log', static fn( $r ) => $r['event_key'] === $event && (int) $r['customer_id'] === $customer_id && $r['ref'] === $ref ) as $row ) {
			$this->db->delete( 'email_log', (int) $row['id'] );
		}
	}

	/**
	 * How many emails were claimed (for tests).
	 *
	 * @param string $event Event key, or '' for all.
	 */
	public function count( string $event = '' ): int {
		return count( $this->db->rows( 'email_log', '' === $event ? null : static fn( $r ) => $r['event_key'] === $event ) );
	}
}
