<?php
/**
 * Tests for StoreApiAccess: anonymous visitors get nothing from the Store API
 * (no prices), while anyone signed in keeps the buy page, cart and checkout.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\StoreApiAccess;
use PHPUnit\Framework\TestCase;

/**
 * Store API access rule.
 */
final class StoreApiAccessTest extends TestCase {

	/** Routes that show prices or run the cart and checkout. */
	private const STORE_ROUTES = array(
		'/wc/store/v1/products',
		'/wc/store/products',
		'/wc/store/v1/products/126',
		'/wc/store/v1/products/126/variations',
		'/wc/store/v1/products/collection-data',
		'/wc/store/v1/cart',
		'/wc/store/v1/cart/add-item',
		'/wc/store/v1/checkout',
		'/wc/store/v1/batch',
		'/WC/Store/V1/Products',
		'wc/store/v1/products',
	);

	public function test_anonymous_visitors_are_refused_every_store_route(): void {
		foreach ( self::STORE_ROUTES as $route ) {
			$this->assertTrue( StoreApiAccess::blocks( $route, false ), $route );
		}
	}

	public function test_signed_in_people_keep_the_buy_page_cart_and_checkout(): void {
		// Customer, kitchen, pz_admin and administrator are all simply "signed in" here:
		// none of them is blocked, so the portal's Buy → cart → checkout keeps working.
		foreach ( self::STORE_ROUTES as $route ) {
			$this->assertFalse( StoreApiAccess::blocks( $route, true ), $route );
		}
	}

	public function test_other_routes_are_left_alone(): void {
		foreach ( array( '/pz/v1/enquiries', '/wp/v2/pages', '/wc/v3/products', '/wc/storefront', '/' ) as $route ) {
			$this->assertFalse( StoreApiAccess::blocks( $route, false ), $route );
		}
	}
}
