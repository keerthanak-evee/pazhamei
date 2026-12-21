<?php
/**
 * KitchenController: REST routes of the kitchen Deliveries page.
 *
 *   GET  /wp-json/pz/v1/kitchen/deliveries         today's list, one row per customer
 *   POST /wp-json/pz/v1/kitchen/deliveries/mark    { date, customer_ids[], status: delivered|failed }
 *   POST /wp-json/pz/v1/kitchen/deliveries/undo    { date, customer_ids[] }  (within 15 minutes)
 *
 * Every route needs a capability (pz_view_kitchen to read, pz_mark_delivery
 * to change) AND a "wp_rest" nonce. The date must be today, and a customer
 * must have an order that date: nothing else can be changed from here
 * (Services\DeliveryService).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Rest;

use Pazhamei\Services\Engine;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kitchen delivery routes.
 */
final class KitchenController {

	/**
	 * Register on rest_api_init.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Route table.
	 */
	public static function routes(): void {
		$args = array(
			'date'         => Guard::date_arg(),
			'customer_ids' => array(
				'type'              => 'array',
				'required'          => true,
				'items'             => array( 'type' => 'integer' ),
				'sanitize_callback' => static fn( $ids ) => array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) ),
			),
		);

		register_rest_route(
			Guard::NAMESPACE,
			'/kitchen/deliveries',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'list' ),
				'permission_callback' => Guard::needs( 'pz_view_kitchen' ),
			)
		);
		register_rest_route(
			Guard::NAMESPACE,
			'/kitchen/deliveries/mark',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'mark' ),
				'permission_callback' => Guard::needs( 'pz_mark_delivery' ),
				'args'                => $args + array(
					'status' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'delivered', 'failed' ),
					),
				),
			)
		);
		register_rest_route(
			Guard::NAMESPACE,
			'/kitchen/deliveries/undo',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'undo' ),
				'permission_callback' => Guard::needs( 'pz_mark_delivery' ),
				'args'                => $args,
			)
		);
	}

	/**
	 * Today's list.
	 */
	public static function list(): WP_REST_Response {
		return Guard::reply( static fn() => self::board() );
	}

	/**
	 * Mark customers delivered or not delivered.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function mark( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				$changed = Engine::live()->deliveries()->mark_customers( (string) $request['date'], (array) $request['customer_ids'], (string) $request['status'], Guard::actor() );
				return self::board() + array( 'changed' => $changed );
			}
		);
	}

	/**
	 * Undo a recent mark.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function undo( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				$changed = Engine::live()->deliveries()->undo( (string) $request['date'], (array) $request['customer_ids'], Guard::actor() );
				return self::board() + array( 'changed' => $changed );
			}
		);
	}

	/**
	 * Today's board, shaped for the page.
	 *
	 * @return array<string, mixed>
	 */
	public static function board(): array {
		$engine = Engine::live();
		return $engine->kitchen()->deliveries( $engine->today(), array( self::class, 'user_name' ) );
	}

	/**
	 * Display name for a user ID.
	 *
	 * @param int $user_id User.
	 */
	public static function user_name( int $user_id ): string {
		$user = get_userdata( $user_id );
		return $user ? $user->display_name : '';
	}
}
