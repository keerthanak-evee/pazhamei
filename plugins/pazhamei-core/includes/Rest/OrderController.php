<?php
/**
 * OrderController: the order builder's one route.
 *
 *   POST /wp-json/pz/v1/order/cart   { plan, mix: { VEG: 2, NONVEG: 1 }, coupon? }
 *
 * Rebuilds the cart from the builder's choice and answers with the server's
 * prices and totals (Woo\OrderBuilder). "coupon" left out keeps the coupon,
 * "" removes it, a code applies it.
 *
 * Needs pz_customer and an X-WP-Nonce header ("wp_rest"), like every route.
 * While "Store open" is off only administrators can build an order.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Rest;

use Pazhamei\Domain\RuleViolation;
use Pazhamei\Domain\StoreGate;
use Pazhamei\Woo\OrderBuilder;
use Pazhamei\Woo\StoreGuard;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Order builder route.
 */
final class OrderController {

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
		register_rest_route(
			Guard::NAMESPACE,
			'/order/cart',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'cart' ),
				'permission_callback' => Guard::needs( 'pz_customer' ),
				'args'                => array(
					'plan'   => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_key',
					),
					'mix'    => array(
						'type'     => 'object',
						'required' => true,
					),
					'coupon' => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * POST /order/cart.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function cart( WP_REST_Request $request ): WP_REST_Response {
		return Guard::reply(
			static function () use ( $request ) {
				if ( ! StoreGuard::allows_current_user() ) {
					throw new RuleViolation( 'store_closed', StoreGate::NOTICE );
				}
				$coupon = $request->has_param( 'coupon' ) ? substr( (string) $request->get_param( 'coupon' ), 0, 40 ) : null;
				return OrderBuilder::sync( get_current_user_id(), (string) $request->get_param( 'plan' ), $request->get_param( 'mix' ), $coupon );
			}
		);
	}
}
