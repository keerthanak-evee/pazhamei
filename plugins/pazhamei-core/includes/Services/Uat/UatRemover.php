<?php
/**
 * UatRemover: `wp pz uat-data --remove`. Deletes exactly what UatData made.
 *
 * It finds the UAT data by its tags and nothing else: users with the user meta
 * `_pz_uat`, WooCommerce orders and coupons with the meta `_pz_uat`, enquiries
 * whose source page is `uat-data`, the fake 6009xx delivery areas, and the
 * menus recorded in the option `pz_uat_data`. The three login accounts
 * (`uat_customer`, `uat_kitchen`, `uat_admin`) stay, so the passwords the owner
 * set keep working; everything they own (orders, packs, days, tickets, notes)
 * is deleted. Runs only on staging and local.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services\Uat;

use Pazhamei\Domain\UatPlan;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Repositories\UatRepository;
use Pazhamei\Services\DeliveryAreaService;
use Pazhamei\Services\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes the UAT data.
 */
final class UatRemover {

	/**
	 * Remove the data (or, with $dry, only count it).
	 *
	 * @param bool $dry Count only.
	 * @return string[] Report lines.
	 */
	public static function run( bool $dry ): array {
		UatData::guard();
		$report  = array();
		$users   = UatPeople::tagged();
		$ids     = array_map( static fn( $u ) => (int) $u->ID, $users );
		$others  = array_values( array_filter( $users, static fn( $u ) => ! UatPlan::is_kept_login( $u->user_login ) ) );
		$orders  = wc_get_orders( array( 'limit' => -1, 'status' => array_keys( wc_get_order_statuses() ), 'return' => 'ids', 'meta_query' => array( array( 'key' => UatData::META, 'value' => '1' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- A dev-only lookup.
		$coupons = get_posts( array( 'post_type' => 'shop_coupon', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => UatData::META, 'meta_value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- A dev-only lookup.
		$marker  = get_option( UatData::MARKER );
		$menus   = is_array( $marker ) ? (array) ( $marker['menus'] ?? array() ) : array();

		$report[] = sprintf( 'Found: %d UAT user(s) (%d will be deleted, %d login accounts kept), %d order(s), %d coupon(s), %d menu(s) to unpublish or delete.', count( $ids ), count( $others ), count( $ids ) - count( $others ), count( $orders ), count( $coupons ), count( (array) ( $menus['published'] ?? array() ) ) );
		if ( $dry ) {
			$report[] = 'Dry run: nothing deleted.';
			return $report;
		}

		foreach ( $orders as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$order->delete( true );
			}
		}
		$report[] = 'Orders deleted: ' . count( $orders ) . '.';

		$counts   = UatRepository::delete_customer_data( $ids );
		$report[] = 'Customer data deleted: ' . implode( ', ', array_map( static fn( $t, $n ) => $t . ' ' . $n, array_keys( $counts ), $counts ) ) . '.';

		$report[] = 'Enquiries deleted: ' . UatRepository::delete_enquiries() . '.';
		$report[] = 'Delivery areas deleted: ' . UatRepository::delete_areas( UatPlan::PIN_FROM, UatPlan::PIN_TO ) . '.';
		DeliveryAreaService::flush();

		foreach ( $coupons as $coupon_id ) {
			wp_delete_post( (int) $coupon_id, true );
		}
		$report[] = 'Coupons deleted: ' . count( $coupons ) . '.';

		$created   = array_map( 'intval', (array) ( $menus['created'] ?? array() ) );
		$published = array_diff( array_map( 'intval', (array) ( $menus['published'] ?? array() ) ), $created );
		if ( $published ) {
			MenuRepository::set_status( array_values( $published ), 'draft', 0, Engine::live()->stamp() );
		}
		UatRepository::delete_menus( $created );
		$report[] = 'Menus: ' . count( $created ) . ' made by the command deleted, ' . count( $published ) . ' put back to draft.';

		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $others as $user ) {
			wp_delete_user( (int) $user->ID );
		}
		$report[] = 'Users deleted: ' . count( $others ) . '. Kept: uat_customer, uat_kitchen, uat_admin (their data is gone).';

		delete_option( UatData::MARKER );
		return $report;
	}
}
