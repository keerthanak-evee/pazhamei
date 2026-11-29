<?php
/**
 * Tests for the "Store open" rule: closed to everyone but administrators.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\StoreGate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Store closed, admin bypass, store open; and the Store API routes it blocks.
 */
final class StoreGateTest extends TestCase {

	public function test_when_closed_customers_and_visitors_cannot_buy(): void {
		$this->assertFalse( StoreGate::allows( false, false ) );
	}

	public function test_when_closed_administrators_can_still_test_the_flow(): void {
		$this->assertTrue( StoreGate::allows( false, true ) );
	}

	public function test_when_open_everyone_can_buy(): void {
		$this->assertTrue( StoreGate::allows( true, false ) );
		$this->assertTrue( StoreGate::allows( true, true ) );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function purchase_routes(): array {
		return array(
			'block checkout'         => array( '/wc/store/v1/checkout' ),
			'checkout with order id' => array( '/wc/store/v1/checkout/123' ),
			'unversioned checkout'   => array( '/wc/store/checkout' ),
			'add to cart'            => array( '/wc/store/v1/cart/add-item' ),
			'update cart'            => array( '/wc/store/v1/cart/update-item' ),
			'coupon'                 => array( '/wc/store/v1/cart/apply-coupon' ),
			'batch'                  => array( '/wc/store/v1/batch' ),
			'upper case'             => array( '/WC/Store/V1/Checkout' ),
		);
	}

	#[DataProvider( 'purchase_routes' )]
	public function test_store_api_purchase_routes_are_blocked_when_closed( string $route ): void {
		$this->assertTrue( StoreGate::blocks_rest( $route, false, false ), $route );
	}

	#[DataProvider( 'purchase_routes' )]
	public function test_store_api_purchase_routes_are_open_to_administrators_and_when_open( string $route ): void {
		$this->assertFalse( StoreGate::blocks_rest( $route, false, true ), 'Administrator bypass: ' . $route );
		$this->assertFalse( StoreGate::blocks_rest( $route, true, false ), 'Store open: ' . $route );
	}

	public function test_other_routes_are_never_blocked(): void {
		foreach ( array( '/wc/store/v1/products', '/wc/store/v1/cart', '/pz/v1/enquiries', '/pz/v1/me/profile', '/wp/v2/pages', '/wc/store/v1/checkoutx' ) as $route ) {
			$this->assertFalse( StoreGate::blocks_rest( $route, false, false ), $route );
		}
	}
}
