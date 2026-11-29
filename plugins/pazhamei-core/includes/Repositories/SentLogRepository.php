<?php
/**
 * SentLogRepository: the sent-email log in MySQL (wp_pz_email_log).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Repositories;

use Pazhamei\Repositories\Contracts\SentLogStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row per email sent, UNIQUE per event, customer and reference.
 */
final class SentLogRepository implements SentLogStore {

	/**
	 * Full table name.
	 */
	public static function table(): string {
		return Db::table( 'email_log' );
	}

	/**
	 * CREATE TABLE for dbDelta.
	 */
	public static function schema(): string {
		$table = self::table();
		return "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_key varchar(40) NOT NULL,
  customer_id bigint(20) unsigned NOT NULL DEFAULT 0,
  ref varchar(40) NOT NULL DEFAULT '',
  sent_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY once (event_key,customer_id,ref)
) " . Db::table_options() . ';';
	}

	/** {@inheritDoc} */
	public function claim( string $event, int $customer_id, string $ref, string $now ): bool {
		try {
			Db::insert(
				self::table(),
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

	/** {@inheritDoc} */
	public function release( string $event, int $customer_id, string $ref ): void {
		Db::delete(
			self::table(),
			array(
				'event_key'   => $event,
				'customer_id' => $customer_id,
				'ref'         => $ref,
			)
		);
	}
}
