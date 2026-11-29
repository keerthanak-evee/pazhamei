<?php
/**
 * StoreGuard: keeps the cart and checkout closed while "Store open" is off.
 *
 * Server-side, on every way into a purchase (Domain\StoreGate decides):
 * - the cart, checkout and order-pay pages redirect to /plans with a short
 *   notice ("?pz_store=soon", shown by the plan cards);
 * - adding to the cart is refused (classic add-to-cart and our Buy links);
 * - the classic checkout form is refused;
 * - WooCommerce's Store API routes that change the cart or place an order
 *   (used by the block cart and checkout) answer 403.
 * Administrators can always test the whole flow. Registration and sign-in
 * are not touched. Hiding the Buy button (plan cards) is only the visible part.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use Pazhamei\Domain\StoreGate;
use Pazhamei\Settings;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Store-open guard.
 */
final class StoreGuard {

	/** Query argument added to /plans when someone was sent away. */
	public const ARG = 'pz_store';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'guard_pages' ), 0 ); // Before ShopRedirects (priority 1).
		add_filter( 'woocommerce_add_to_cart_validation', array( self::class, 'guard_add_to_cart' ), 1 );
		add_action( 'woocommerce_checkout_process', array( self::class, 'guard_classic_checkout' ), 1 );
		add_filter( 'rest_pre_dispatch', array( self::class, 'guard_store_api' ), 5, 3 );
	}

	/**
	 * Is the "Store open" setting on?
	 */
	public static function is_open(): bool {
		return (bool) Settings::get( 'store_open' );
	}

	/**
	 * May the signed-in person (or visitor) buy right now?
	 */
	public static function allows_current_user(): bool {
		return StoreGate::allows( self::is_open(), current_user_can( 'manage_options' ) );
	}

	/**
	 * Where people are sent: /plans with the notice flag.
	 */
	public static function closed_url(): string {
		return add_query_arg( self::ARG, 'soon', home_url( '/plans/' ) );
	}

	/**
	 * Cart, checkout and order-pay pages: send everyone but administrators to /plans.
	 */
	public static function guard_pages(): void {
		if ( ! function_exists( 'is_cart' ) || self::allows_current_user() ) {
			return;
		}
		if ( is_cart() || ( is_checkout() && ! is_wc_endpoint_url( 'order-received' ) ) ) {
			wp_safe_redirect( self::closed_url() );
			exit;
		}
	}

	/**
	 * Refuse adding to the cart.
	 *
	 * @param mixed $passed Whether the item may be added.
	 * @return mixed
	 */
	public static function guard_add_to_cart( $passed ) {
		if ( self::allows_current_user() ) {
			return $passed;
		}
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice( StoreGate::NOTICE, 'notice' );
		}
		return false;
	}

	/**
	 * Refuse the classic checkout form.
	 */
	public static function guard_classic_checkout(): void {
		if ( ! self::allows_current_user() ) {
			wc_add_notice( StoreGate::NOTICE, 'error' );
		}
	}

	/**
	 * Refuse Store API requests that change the cart or place an order.
	 *
	 * @param mixed            $result  Response so far (null = carry on).
	 * @param \WP_REST_Server  $server  Server.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed
	 */
	public static function guard_store_api( $result, $server, $request ) {
		if ( null !== $result || ! $request instanceof \WP_REST_Request ) {
			return $result;
		}
		if ( StoreGate::blocks_rest( $request->get_route(), self::is_open(), current_user_can( 'manage_options' ) ) ) {
			return new WP_Error( 'pz_store_closed', StoreGate::NOTICE, array( 'status' => 403 ) );
		}
		return $result;
	}
}
