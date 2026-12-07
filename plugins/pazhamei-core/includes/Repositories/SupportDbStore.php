<?php
/**
 * SupportDbStore: the SupportStore the live site uses, backed by
 * SupportRepository's SQL. (Tests use an in-memory SupportStore.)
 *
 * @package Pazhamei
 */

namespace Pazhamei\Repositories;

use Pazhamei\Repositories\Contracts\SupportStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Support tickets in MySQL.
 */
final class SupportDbStore implements SupportStore {

	/** {@inheritDoc} */
	public function find( int $ticket_id ): ?array {
		return SupportRepository::find( $ticket_id );
	}

	/** {@inheritDoc} */
	public function for_customer( int $customer_id ): array {
		return SupportRepository::for_customer( $customer_id );
	}

	/** {@inheritDoc} */
	public function add_message( int $ticket_id, int $author_id, string $author_role, string $body, string $now ): int {
		return SupportRepository::add_message( $ticket_id, $author_id, $author_role, $body, $now );
	}

	/** {@inheritDoc} */
	public function set_status( int $ticket_id, string $status, string $now ): void {
		SupportRepository::set_status( $ticket_id, $status, $now );
	}
}
