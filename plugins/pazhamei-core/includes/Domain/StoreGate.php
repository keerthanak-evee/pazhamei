<?php
/**
 * StoreGate: may this person buy right now?
 *
 * The "Store open" setting (Pazhamei → Settings) is OFF until go-live. While
 * it is off, nobody but an administrator can reach the cart or the checkout,
 * add a plan to the cart, or place an order, by any route: the pages, the
 * Buy links, the classic checkout form or WooCommerce's Store API (used by
 * the block checkout). Registration and sign-in are not affected.
 * Administrators can always test the whole flow.
 *
 * Plain PHP, unit-tested. Woo\StoreGuard applies it in WordPress.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The store-open rule.
 */
final class StoreGate {

	/** Shown when someone is sent away from the cart or checkout. */
	public const NOTICE = 'We are opening soon. Plans can’t be bought just yet: send us an enquiry and we’ll let you know as soon as we open.';

	/** Store API routes that change the cart or place an order. */
	private const BLOCKED_ROUTES = '#^/wc/store(?:/v\d+)?/(?:checkout|batch|cart/(?:add-item|update-item|remove-item|apply-coupon|remove-coupon|select-shipping-rate|update-customer|extensions))(?:/|$)#';

	/**
	 * May this person buy?
	 *
	 * @param bool $store_open The "Store open" setting.
	 * @param bool $is_admin   The person is an administrator.
	 */
	public static function allows( bool $store_open, bool $is_admin ): bool {
		return $store_open || $is_admin;
	}

	/**
	 * Should this Store API request be refused?
	 *
	 * @param string $route      REST route, e.g. "/wc/store/v1/checkout".
	 * @param bool   $store_open The "Store open" setting.
	 * @param bool   $is_admin   The person is an administrator.
	 */
	public static function blocks_rest( string $route, bool $store_open, bool $is_admin ): bool {
		if ( self::allows( $store_open, $is_admin ) ) {
			return false;
		}
		$route = '/' . ltrim( strtolower( $route ), '/' );
		return 1 === preg_match( self::BLOCKED_ROUTES, $route );
	}
}
