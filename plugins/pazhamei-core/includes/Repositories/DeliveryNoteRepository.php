<?php
/**
 * DeliveryNoteRepository: the admin's follow-up note for one customer on one day.
 *
 * One row per customer and date (UNIQUE), so saving again changes the note.
 * An empty note removes the row. The only place SQL for this table lives.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Repositories;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delivery follow-up notes in MySQL.
 */
final class DeliveryNoteRepository {

	/**
	 * Full table name.
	 */
	public static function table(): string {
		return Db::table( 'delivery_notes' );
	}

	/**
	 * CREATE TABLE for dbDelta.
	 */
	public static function schema(): string {
		$table = self::table();
		return "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  customer_id bigint(20) unsigned NOT NULL,
  service_date date NOT NULL,
  note varchar(500) NOT NULL DEFAULT '',
  updated_by bigint(20) unsigned NOT NULL DEFAULT 0,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY customer_day (customer_id,service_date),
  KEY service_date (service_date)
) " . Db::table_options() . ';';
	}

	/**
	 * Notes for a date: customer ID => note.
	 *
	 * @param string $date Y-m-d.
	 * @return array<int, string>
	 */
	public function for_date( string $date ): array {
		$rows = Db::results( Db::wpdb()->prepare( 'SELECT customer_id, note FROM %i WHERE service_date = %s', self::table(), $date ) );
		$out  = array();
		foreach ( $rows as $row ) {
			$out[ (int) $row['customer_id'] ] = (string) $row['note'];
		}
		return $out;
	}

	/**
	 * The note for one customer and day ('' if none).
	 *
	 * @param int    $customer_id Customer.
	 * @param string $date        Y-m-d.
	 */
	public function get( int $customer_id, string $date ): string {
		return (string) Db::wpdb()->get_var( Db::wpdb()->prepare( 'SELECT note FROM %i WHERE customer_id = %d AND service_date = %s', self::table(), $customer_id, $date ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared; admin-only read.
	}

	/**
	 * Save a note (an empty note removes it).
	 *
	 * @param int    $customer_id Customer.
	 * @param string $date        Y-m-d.
	 * @param string $note        The note.
	 * @param int    $user_id     The admin.
	 * @param string $now         IST time.
	 */
	public function save( int $customer_id, string $date, string $note, int $user_id, string $now ): void {
		if ( '' === $note ) {
			Db::delete( self::table(), array( 'customer_id' => $customer_id, 'service_date' => $date ) );
			return;
		}
		Db::wpdb()->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared upsert.
			Db::wpdb()->prepare(
				'INSERT INTO %i (customer_id, service_date, note, updated_by, updated_at) VALUES (%d, %s, %s, %d, %s) ON DUPLICATE KEY UPDATE note = VALUES(note), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)',
				self::table(),
				$customer_id,
				$date,
				$note,
				$user_id,
				$now
			)
		);
	}
}
