<?php
/**
 * UatRepository: the SQL behind `wp pz uat-data --remove`.
 *
 * It deletes the rows that belong to the UAT test customers (found by their
 * customer IDs), the UAT enquiries (marked by their source page) and the UAT
 * menus (by ID). It never deletes by anything broader. Used only by
 * Services\Uat\UatRemover, which runs only on local and staging.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Repositories;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deletes UAT rows.
 */
final class UatRepository {

	/** Enquiries made by the UAT command carry this as their source page. */
	public const SOURCE = 'uat-data';

	/**
	 * Delete everything the engine and the portals hold for these customers: packs,
	 * schedule rows, pauses, daily orders, trial claims, delivery notes, support
	 * tickets and messages, sent-email log rows, allergens and profiles, and their
	 * change-log entries. WordPress users and WooCommerce orders are not touched here.
	 *
	 * @param int[] $customer_ids Customers.
	 * @return array<string, int> Table => rows deleted.
	 */
	public static function delete_customer_data( array $customer_ids ): array {
		$ids = array_values( array_filter( array_map( 'intval', $customer_ids ) ) );
		if ( ! $ids ) {
			return array();
		}
		$db     = Db::wpdb();
		$in     = Db::placeholders( $ids, '%d' );
		$counts = array();

		$packs   = Db::ints( $db->prepare( 'SELECT id FROM %i WHERE customer_id IN (' . $in . ')', array_merge( array( Db::table( 'subscriptions' ) ), $ids ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- Placeholders only.
		$days    = Db::ints( $db->prepare( 'SELECT id FROM %i WHERE customer_id IN (' . $in . ')', array_merge( array( Db::table( 'schedule' ) ), $ids ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- Placeholders only.
		$tickets = Db::ints( $db->prepare( 'SELECT id FROM %i WHERE customer_id IN (' . $in . ')', array_merge( array( Db::table( 'support_tickets' ) ), $ids ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- Placeholders only.

		// Change log first (it points at the ids above), then the rows themselves.
		$counts['change_log'] = 0;
		foreach ( array( 'subscription' => $packs, 'schedule' => $days, 'ticket' => $tickets, 'customer' => $ids, 'delivery_note' => $ids ) as $type => $entity_ids ) {
			foreach ( array_chunk( $entity_ids, 500 ) as $chunk ) {
				$counts['change_log'] += Db::query( $db->prepare( 'DELETE FROM %i WHERE entity_type = %s AND entity_id IN (' . Db::placeholders( $chunk, '%d' ) . ')', array_merge( array( Db::table( 'change_log' ), $type ), $chunk ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- Placeholders only.
			}
		}
		if ( $tickets ) {
			$counts['support_messages'] = Db::query( $db->prepare( 'DELETE FROM %i WHERE ticket_id IN (' . Db::placeholders( $tickets, '%d' ) . ')', array_merge( array( Db::table( 'support_messages' ) ), $tickets ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- Placeholders only.
		}
		foreach ( array( 'support_tickets', 'daily_orders', 'schedule', 'pauses', 'subscriptions', 'trial_claims', 'delivery_notes', 'email_log', 'customer_allergens', 'customer_profiles' ) as $table ) {
			$counts[ $table ] = Db::query( $db->prepare( 'DELETE FROM %i WHERE customer_id IN (' . $in . ')', array_merge( array( Db::table( $table ) ), $ids ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- Placeholders only.
		}
		return $counts;
	}

	/**
	 * Delete the enquiries the UAT command made.
	 */
	public static function delete_enquiries(): int {
		return Db::query( Db::wpdb()->prepare( 'DELETE FROM %i WHERE source_page = %s', EnquiryRepository::table(), self::SOURCE ) );
	}

	/**
	 * Delete menus (and their dishes) by ID.
	 *
	 * @param int[] $menu_ids Menus the UAT command made.
	 */
	public static function delete_menus( array $menu_ids ): int {
		$ids = array_values( array_filter( array_map( 'intval', $menu_ids ) ) );
		if ( ! $ids ) {
			return 0;
		}
		$db = Db::wpdb();
		$in = Db::placeholders( $ids, '%d' );
		Db::query( $db->prepare( 'DELETE FROM %i WHERE menu_id IN (' . $in . ')', array_merge( array( Db::table( 'menu_items' ) ), $ids ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- Placeholders only.
		return Db::query( $db->prepare( 'DELETE FROM %i WHERE id IN (' . $in . ')', array_merge( array( Db::table( 'menus' ) ), $ids ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- Placeholders only.
	}

	/**
	 * Delete the fake delivery areas (pincodes in a range).
	 *
	 * @param int $from First pincode.
	 * @param int $to   Last pincode.
	 */
	public static function delete_areas( int $from, int $to ): int {
		return Db::query( Db::wpdb()->prepare( 'DELETE FROM %i WHERE CAST(pincode AS UNSIGNED) BETWEEN %d AND %d', Db::table( 'delivery_areas' ), $from, $to ) );
	}
}
