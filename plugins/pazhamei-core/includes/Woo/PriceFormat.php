<?php
/**
 * Prices in whole rupees with Indian digit grouping.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use Pazhamei\Domain\Money;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every WooCommerce price shows as ₹1,800 or ₹1,23,456: no ".00".
 * Plans are priced in whole rupees, so WooCommerce works with 0 decimals
 * (this also rounds a percentage coupon to whole rupees, once, in the cart,
 * so the rows always add up to the total the customer pays). Set in code so
 * every server gets it with the deploy; the WooCommerce setting is ignored.
 */
final class PriceFormat {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'wc_get_price_decimals', array( self::class, 'decimals' ), 20 );
		add_filter( 'formatted_woocommerce_price', array( self::class, 'grouping' ), 20, 2 );
	}

	/**
	 * Whole rupees.
	 */
	public static function decimals(): int {
		return 0;
	}

	/**
	 * 123456 → "1,23,456" (WooCommerce adds the ₹ and any minus sign).
	 *
	 * @param string $formatted WooCommerce's number.
	 * @param float  $price     Unformatted price (never negative here).
	 */
	public static function grouping( $formatted, $price ) {
		return ltrim( Money::rupees( round( abs( (float) $price ) ) ), '₹' );
	}
}
