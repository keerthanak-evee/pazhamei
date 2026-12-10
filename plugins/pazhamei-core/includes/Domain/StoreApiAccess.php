<?php
/**
 * StoreApiAccess: anonymous visitors get no answer from WooCommerce's Store API.
 *
 * The Store API (/wp-json/wc/store/...) lists products with their prices and
 * runs the block cart and checkout. Visitors never see prices (owner rule), and
 * buying needs a signed-in, verified customer, so a visitor has no use for any
 * of it. Everyone who is signed in (customers, kitchen, staff, administrators)
 * is let through; StoreGuard and the checkout rules still apply to them.
 *
 * Plain PHP, unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Who may call the Store API.
 */
final class StoreApiAccess {

	/** Shown to a visitor whose request was refused. */
	public const MESSAGE = 'Please sign in to see plans and prices.';

	/** Any Store API route, any version. */
	private const STORE_ROUTES = '#^/wc/store(?:/|$)#';

	/**
	 * Should this REST request be refused?
	 *
	 * @param string $route     REST route, e.g. "/wc/store/v1/products".
	 * @param bool   $logged_in Someone is signed in.
	 */
	public static function blocks( string $route, bool $logged_in ): bool {
		if ( $logged_in ) {
			return false;
		}
		$route = '/' . ltrim( strtolower( $route ), '/' );
		return 1 === preg_match( self::STORE_ROUTES, $route );
	}
}
