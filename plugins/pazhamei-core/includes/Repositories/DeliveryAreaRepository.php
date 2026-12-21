<?php
/**
 * DeliveryAreaRepository: wp_pz_delivery_areas in MySQL (0.9.0). One row
 * per pincode: area name, delivery charge per day (whole rupees) and
 * whether it is active. See docs/DATA-MODEL.md.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Repositories;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delivery areas, stored in MySQL.
 */
final class DeliveryAreaRepository {

	/**
	 * Full table name.
	 */
	public static function table(): string {
		return Db::table( 'delivery_areas' );
	}

	/**
	 * CREATE TABLE for dbDelta.
	 */
	public static function schema(): string {
		$table = self::table();
		return "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  pincode varchar(6) NOT NULL,
  area varchar(100) NOT NULL DEFAULT '',
  charge_per_day int(10) unsigned NOT NULL DEFAULT 0,
  active tinyint(1) NOT NULL DEFAULT 1,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY pincode (pincode),
  KEY active (active)
) " . Db::table_options() . ';';
	}

	/**
	 * Every area, by area name then pincode.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function all(): array {
		return array_map( array( self::class, 'typed' ), Db::results( Db::wpdb()->prepare( 'SELECT * FROM %i ORDER BY area, pincode', self::table() ) ) );
	}

	/**
	 * Active areas only.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function active(): array {
		return array_map( array( self::class, 'typed' ), Db::results( Db::wpdb()->prepare( 'SELECT * FROM %i WHERE active = 1 ORDER BY area, pincode', self::table() ) ) );
	}

	/**
	 * One area by pincode (active or not), or null.
	 *
	 * @param string $pincode 6 digits.
	 * @return array<string, mixed>|null
	 */
	public function find_by_pincode( string $pincode ): ?array {
		$row = Db::row( Db::wpdb()->prepare( 'SELECT * FROM %i WHERE pincode = %s', self::table(), $pincode ) );
		return $row ? self::typed( $row ) : null;
	}

	/**
	 * Number of rows.
	 */
	public function count(): int {
		return (int) Db::value( Db::wpdb()->prepare( 'SELECT COUNT(*) FROM %i', self::table() ) );
	}

	/**
	 * Add a pincode, or update it if it is already there.
	 *
	 * @param array{pincode: string, area: string, charge_per_day: int, active: int} $values Checked values.
	 * @param string                                                                  $now    IST time.
	 * @return string 'added' or 'updated'.
	 */
	public function save( array $values, string $now ): string {
		$existing = $this->find_by_pincode( $values['pincode'] );
		if ( $existing ) {
			Db::update( self::table(), $values + array( 'updated_at' => $now ), array( 'id' => (int) $existing['id'] ) );
			return 'updated';
		}
		Db::insert( self::table(), $values + array( 'created_at' => $now, 'updated_at' => $now ) );
		return 'added';
	}

	/**
	 * Turn a pincode on or off.
	 *
	 * @param string $pincode 6 digits.
	 * @param bool   $active  On or off.
	 * @param string $now     IST time.
	 */
	public function set_active( string $pincode, bool $active, string $now ): void {
		Db::update(
			self::table(),
			array(
				'active'     => $active ? 1 : 0,
				'updated_at' => $now,
			),
			array( 'pincode' => $pincode )
		);
	}

	/**
	 * How many customers and open packs each pincode has (pincode = the customer's billing postcode).
	 * Open packs are active, paused or queued.
	 *
	 * @return array<string, array{customers: int, packs: int}> Pincode => counts.
	 */
	public function usage(): array {
		global $wpdb;
		$meta = $wpdb->prefix . 'usermeta';
		$subs = Db::table( 'subscriptions' );
		$rows = Db::results(
			$wpdb->prepare(
				"SELECT m.meta_value AS pincode, COUNT(DISTINCT m.user_id) AS customers, COUNT(s.id) AS packs
				 FROM %i m LEFT JOIN %i s ON s.customer_id = m.user_id AND s.status IN ('active','paused','queued')
				 WHERE m.meta_key = 'billing_postcode' AND m.meta_value <> ''
				 GROUP BY m.meta_value",
				$meta,
				$subs
			)
		);
		$out  = array();
		foreach ( $rows as $row ) {
			$out[ (string) $row['pincode'] ] = array(
				'customers' => (int) $row['customers'],
				'packs'     => (int) $row['packs'],
			);
		}
		return $out;
	}

	/**
	 * Cast the columns.
	 *
	 * @param array<string, mixed> $row Raw row.
	 * @return array<string, mixed>
	 */
	private static function typed( array $row ): array {
		$row['id']             = (int) $row['id'];
		$row['pincode']        = (string) $row['pincode'];
		$row['area']           = (string) $row['area'];
		$row['charge_per_day'] = (int) $row['charge_per_day'];
		$row['active']         = (int) $row['active'];
		return $row;
	}
}
