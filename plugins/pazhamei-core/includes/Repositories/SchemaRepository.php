<?php
/**
 * SchemaRepository: checks the storage engine of every wp_pz_* table.
 *
 * Transactions and SELECT ... FOR UPDATE only work on InnoDB. dbDelta never
 * changes the engine of an existing table, so after creating tables the
 * installer calls convert_to_innodb() for any table that is not InnoDB yet.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Repositories;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Table engine checks.
 */
final class SchemaRepository {

	/**
	 * Every wp_pz_* table with its engine and exact row count.
	 * (information_schema's TABLE_ROWS is a cached estimate, so rows are counted.)
	 *
	 * @return array<int, array{table: string, engine: string, rows: int}>
	 */
	public static function tables(): array {
		$db   = Db::wpdb();
		$like = $db->esc_like( $db->prefix . 'pz_' ) . '%';
		$rows = Db::results(
			$db->prepare(
				'SELECT TABLE_NAME AS name, ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE %s ORDER BY TABLE_NAME',
				$like
			)
		);
		return array_map(
			static fn( array $r ) => array(
				'table'  => (string) $r['name'],
				'engine' => (string) $r['engine'],
				'rows'   => (int) Db::value( $db->prepare( 'SELECT COUNT(*) FROM %i', (string) $r['name'] ) ),
			),
			$rows
		);
	}

	/**
	 * Drop an index if the table has it (dbDelta adds indexes but never removes
	 * or replaces them). Used when a unique key changes shape.
	 *
	 * @param string $table Full table name.
	 * @param string $index Index name.
	 * @return bool True if it was dropped.
	 */
	public static function drop_index_if_exists( string $table, string $index ): bool {
		$db     = Db::wpdb();
		$exists = (int) Db::value(
			$db->prepare(
				'SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND INDEX_NAME = %s',
				$table,
				$index
			)
		);
		if ( ! $exists ) {
			return false;
		}
		Db::query( $db->prepare( 'ALTER TABLE %i DROP INDEX %i', $table, $index ) );
		return true;
	}

	/**
	 * Drop an index only while it is still UNIQUE. Run before dbDelta when a
	 * unique key becomes a plain one with the same name: dbDelta then adds the
	 * plain index, and later upgrades leave it alone.
	 *
	 * @param string $table Full table name.
	 * @param string $index Index name.
	 * @return bool True if it was dropped.
	 */
	public static function drop_unique_index( string $table, string $index ): bool {
		$db     = Db::wpdb();
		$unique = (int) Db::value(
			$db->prepare(
				'SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND INDEX_NAME = %s AND NON_UNIQUE = 0',
				$table,
				$index
			)
		);
		if ( ! $unique ) {
			return false;
		}
		Db::query( $db->prepare( 'ALTER TABLE %i DROP INDEX %i', $table, $index ) );
		return true;
	}

	/**
	 * Convert any wp_pz_* table that is not InnoDB.
	 *
	 * @return string[] Tables that were converted.
	 */
	public static function convert_to_innodb(): array {
		$converted = array();
		foreach ( self::tables() as $table ) {
			if ( 'innodb' !== strtolower( $table['engine'] ) ) {
				Db::query( Db::wpdb()->prepare( 'ALTER TABLE %i ENGINE=InnoDB', $table['table'] ) );
				$converted[] = $table['table'];
			}
		}
		return $converted;
	}
}
