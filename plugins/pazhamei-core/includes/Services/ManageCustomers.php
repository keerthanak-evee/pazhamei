<?php
/**
 * ManageCustomers: finding customers and gathering one customer's page in /manage.
 *
 * Search looks at name, email, login, mobile, pincode and the customer number.
 * Only accounts with the `customer` role are ever listed or opened here, so
 * the portal can never be used to read or change a staff account.
 *
 * The profile reads the same data the customer sees on their own pages
 * (DashboardView, HistoryView, CalendarView) plus what only an admin needs:
 * verification status, trial claim, orders and the change log.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\PackStatus;
use Pazhamei\Domain\Plans;
use Pazhamei\Rest\SupportController;
use WP_User_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Customer list and profile data for the admin portal.
 */
final class ManageCustomers {

	/** Customers per page in the list. */
	public const PER_PAGE = 20;

	/**
	 * Is this user a customer account (and so allowed to be opened in /manage)?
	 *
	 * @param int $user_id User.
	 */
	public static function is_customer( int $user_id ): bool {
		$user = $user_id > 0 ? get_userdata( $user_id ) : false;
		return $user && in_array( 'customer', (array) $user->roles, true );
	}

	/**
	 * One page of customers, newest first, optionally filtered by a search text.
	 *
	 * @param Engine $engine Engine.
	 * @param string $text   Search text ('' = everyone).
	 * @param int    $page   Page number from 1.
	 * @return array{rows: array<int, array<string, mixed>>, total: int, pages: int}
	 */
	public static function list( Engine $engine, string $text, int $page ): array {
		$args = array(
			'role'    => 'customer',
			'orderby' => 'ID',
			'order'   => 'DESC',
			'number'  => self::PER_PAGE,
			'paged'   => max( 1, $page ),
			'fields'  => 'all',
		);
		$text = trim( $text );
		if ( '' !== $text ) {
			$ids = self::search_ids( $text );
			if ( ! $ids ) {
				return array( 'rows' => array(), 'total' => 0, 'pages' => 1 );
			}
			$args['include'] = $ids;
		}
		$query = new WP_User_Query( $args + array( 'count_total' => true ) );
		$rows  = array();
		foreach ( (array) $query->get_results() as $user ) {
			$rows[] = self::row( $engine, $user );
		}
		$total = (int) $query->get_total();
		return array( 'rows' => $rows, 'total' => $total, 'pages' => max( 1, (int) ceil( $total / self::PER_PAGE ) ) );
	}

	/**
	 * User IDs matching a search text: name, email, login, mobile, pincode or customer number.
	 *
	 * @param string $text Search text.
	 * @return int[]
	 */
	public static function search_ids( string $text ): array {
		$by_text = new WP_User_Query(
			array(
				'search'         => '*' . $text . '*',
				'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
				'fields'         => 'ID',
				'number'         => 200,
			)
		);
		$ids     = array_map( 'intval', (array) $by_text->get_results() );
		foreach ( array( 'billing_phone', 'billing_postcode' ) as $key ) {
			$by_meta = new WP_User_Query(
				array(
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- A small, admin-only search.
						array(
							'key'     => $key,
							'value'   => $text,
							'compare' => 'LIKE',
						),
					),
					'fields'     => 'ID',
					'number'     => 200,
				)
			);
			$ids     = array_merge( $ids, array_map( 'intval', (array) $by_meta->get_results() ) );
		}
		if ( ctype_digit( $text ) ) {
			$ids[] = (int) $text;
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * One row of the list.
	 *
	 * @param Engine   $engine Engine.
	 * @param \WP_User $user   Customer.
	 * @return array<string, mixed>
	 */
	private static function row( Engine $engine, $user ): array {
		$id       = (int) $user->ID;
		$profile  = $engine->stores->profiles->get( $id ) ?: array();
		$pincode  = (string) get_user_meta( $id, 'billing_postcode', true );
		$area     = '' !== $pincode ? DeliveryAreaService::lookup( $pincode ) : null;
		$packs    = $engine->stores->subscriptions->for_customer( $id, PackStatus::OPEN );
		$current  = null;
		foreach ( $packs as $pack ) {
			if ( in_array( $pack->status, PackStatus::CURRENT, true ) ) {
				$current = DashboardView::pack( $pack );
				break;
			}
		}
		return array(
			'id'       => $id,
			'name'     => $user->display_name,
			'email'    => $user->user_email,
			'mobile'   => (string) ( $profile['mobile'] ?? '' ) ?: (string) get_user_meta( $id, 'billing_phone', true ),
			'pincode'  => $pincode,
			'area'     => $area ? (string) $area['area'] : '',
			'verified' => EmailVerificationService::is_verified( $id ),
			'plan'     => $current ? $current['name'] . ' · ' . $current['mealType'] : '',
			'planNote' => $current ? $current['statusLabel'] . ', ends ' . $current['end'] : ( $packs ? 'Plan starts later' : 'No plan' ),
			'queued'   => count( array_filter( $packs, static fn( $p ): bool => PackStatus::QUEUED === $p->status ) ),
		);
	}

	/**
	 * Everything one customer's page shows.
	 *
	 * @param Engine $engine Engine.
	 * @param int    $id     Customer (already checked with is_customer()).
	 * @return array<string, mixed>
	 */
	public static function profile( Engine $engine, int $id ): array {
		$user    = get_userdata( $id );
		$profile = $engine->stores->profiles->get( $id ) ?: array();
		$billing = new \WC_Customer( $id );
		$pincode = $billing->get_billing_postcode();
		$area    = '' !== $pincode ? DeliveryAreaService::lookup( $pincode ) : null;

		$allergens = array();
		foreach ( $engine->stores->profiles->allergens( $id ) as $row ) {
			$allergens[] = ( $row['name'] ?? '' ) . ( ! empty( $row['severity'] ) ? ' (' . $row['severity'] . ')' : '' );
		}
		$trial = $engine->stores->subscriptions->has_plan( $id, 'TRIAL' ) || $engine->stores->trial_claims->exists_for_customer( $id );

		return array(
			'id'         => $id,
			'name'       => $user->display_name,
			'email'      => $user->user_email,
			'registered' => Dates::display( get_date_from_gmt( (string) $user->user_registered, 'Y-m-d' ) ),
			'verified'   => EmailVerificationService::is_verified( $id ),
			'mobile'     => (string) ( $profile['mobile'] ?? '' ) ?: $billing->get_billing_phone(),
			'address'    => WelcomeView::address_line( $billing->get_billing_address_1(), '', $billing->get_billing_city(), $pincode ),
			'landmark'   => $billing->get_billing_address_2(),
			'area'       => $area ? (string) $area['area'] : '',
			'diet'       => (string) ( Plans::MEAL_TYPES[ $profile['dietary_preference'] ?? '' ] ?? '' ),
			'allergens'  => $allergens,
			'notes'      => (string) ( $profile['instructions'] ?? '' ),
			'remindEve'  => ! empty( $profile['remind_tomorrow'] ),
			'remindRen'  => ! isset( $profile['remind_renewal'] ) || ! empty( $profile['remind_renewal'] ),
			'trial'      => $trial,
			'dash'       => DashboardView::build( $engine, $id ),
			'packs'      => HistoryView::packs( $engine, $id ),
			'orders'     => self::orders( $id ),
			'tickets'    => SupportController::tickets( $id ),
			'log'        => self::log( $engine, $id ),
		);
	}

	/**
	 * The customer's WooCommerce orders (read only).
	 *
	 * @param int $id Customer.
	 * @return array<int, array<string, mixed>>
	 */
	private static function orders( int $id ): array {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}
		$out = array();
		foreach ( wc_get_orders( array( 'customer_id' => $id, 'limit' => 50, 'orderby' => 'date', 'order' => 'DESC', 'return' => 'objects' ) ) as $order ) {
			if ( ! $order instanceof \WC_Order ) {
				continue;
			}
			$created = $order->get_date_created();
			$out[]   = array(
				'id'     => $order->get_id(),
				'number' => $order->get_order_number(),
				'date'   => $created ? Dates::display( $created->date( 'Y-m-d' ) ) : '',
				'status' => wc_get_order_status_name( $order->get_status() ),
				'total'  => (float) $order->get_total(),
				'ref'    => (string) $order->get_transaction_id(),
				'lines'  => implode( ', ', array_map( static fn( $item ): string => $item->get_name(), array_values( $order->get_items() ) ) ),
			);
		}
		return $out;
	}

	/**
	 * The change log for the customer, their packs and their days. Newest first.
	 *
	 * @param Engine $engine Engine.
	 * @param int    $id     Customer.
	 * @return array<int, array<string, string>>
	 */
	private static function log( Engine $engine, int $id ): array {
		$log  = $engine->stores->change_log;
		$rows = $log->for_entity( 'customer', $id );
		foreach ( $engine->stores->subscriptions->for_customer( $id ) as $pack ) {
			$rows = array_merge( $rows, $log->for_entity( 'subscription', $pack->id ) );
		}
		foreach ( $engine->stores->schedule->for_customer( $id ) as $day ) {
			$rows = array_merge( $rows, $log->for_entity( 'schedule', $day->id ) );
		}
		usort( $rows, static fn( array $a, array $b ): int => (int) $b['id'] <=> (int) $a['id'] );
		$out = array();
		foreach ( array_slice( $rows, 0, 150 ) as $row ) {
			$user  = (int) $row['actor_id'] > 0 ? get_userdata( (int) $row['actor_id'] ) : false;
			$out[] = array(
				'when'   => (string) $row['created_at'],
				'who'    => ( $user ? $user->display_name : 'System' ) . ' (' . $row['actor_role'] . ')',
				'action' => str_replace( '_', ' ', (string) $row['action'] ),
				'reason' => (string) $row['reason'],
			);
		}
		return $out;
	}
}
