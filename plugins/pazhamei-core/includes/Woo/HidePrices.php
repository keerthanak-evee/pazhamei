<?php
/**
 * HidePrices: visitors who are not signed in never see a price.
 *
 * Shop and product pages already redirect to /plans (ShopRedirects), but prices
 * can still leak through WooCommerce's price HTML (blocks, widgets, feeds) and
 * the product structured data that search engines read. This removes both for
 * visitors. Signed-in customers see prices (Phase 4).
 *
 * WooCommerce's Store API (/wp-json/wc/store/...) also lists products with
 * their prices, so it answers 401 to anonymous visitors (Domain\StoreApiAccess).
 * Anyone signed in (customers, kitchen, staff, administrators) still gets it.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use Pazhamei\Domain\StoreApiAccess;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Price hiding for visitors.
 */
final class HidePrices {

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_get_price_html', array( self::class, 'price_html' ), 100 );
		add_filter( 'woocommerce_structured_data_product', array( self::class, 'structured_data' ), 100 );
		add_filter( 'rest_pre_dispatch', array( self::class, 'guard_store_api' ), 4, 3 );
	}

	/**
	 * Refuse every Store API request from an anonymous visitor.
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
		if ( StoreApiAccess::blocks( $request->get_route(), is_user_logged_in() ) ) {
			return new WP_Error( 'pz_sign_in_required', StoreApiAccess::MESSAGE, array( 'status' => 401 ) );
		}
		return $result;
	}

	/**
	 * No price HTML for visitors.
	 *
	 * @param string $html Price HTML.
	 */
	public static function price_html( $html ) {
		return is_user_logged_in() ? $html : '';
	}

	/**
	 * Remove the price ("offers") from product structured data for visitors.
	 *
	 * @param array<string, mixed> $markup Structured data.
	 * @return array<string, mixed>
	 */
	public static function structured_data( $markup ) {
		if ( ! is_user_logged_in() && is_array( $markup ) ) {
			unset( $markup['offers'] );
		}
		return $markup;
	}
}
