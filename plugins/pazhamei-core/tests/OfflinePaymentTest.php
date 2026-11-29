<?php
/**
 * Tests for the offline payment method's rules: never selectable by a customer,
 * and an order paid this way only activates a pack when an admin made it.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Woo\OfflinePayment;
use PHPUnit\Framework\TestCase;

/**
 * Offline payment guard.
 */
final class OfflinePaymentTest extends TestCase {

	private const SECRET = 'site-secret';

	public function test_a_customer_checkout_never_offers_the_offline_method(): void {
		$offered = array(
			'razorpay'              => 'Razorpay',
			OfflinePayment::ID      => 'Offline payment',
			'pz_test_pay'           => 'Test Pay',
		);

		$for_customer = OfflinePayment::filter_available( $offered );

		$this->assertArrayNotHasKey( OfflinePayment::ID, $for_customer, 'A customer can not select the offline method' );
		$this->assertSame( array( 'razorpay', 'pz_test_pay' ), array_keys( $for_customer ) );
	}

	public function test_the_filter_leaves_a_list_without_it_alone(): void {
		$this->assertSame( array( 'razorpay' => 1 ), OfflinePayment::filter_available( array( 'razorpay' => 1 ) ) );
	}

	public function test_an_offline_order_not_made_by_an_admin_does_not_activate_a_pack(): void {
		// A customer (or anyone) who got an order into the offline method: no creator, no signature.
		$this->assertFalse( OfflinePayment::may_activate( OfflinePayment::ID, 55, 0, false, '', self::SECRET ) );
		// A forged "created by" with no valid signature.
		$this->assertFalse( OfflinePayment::may_activate( OfflinePayment::ID, 55, 1, true, 'not-the-signature', self::SECRET ) );
		// A signature for a different order.
		$this->assertFalse( OfflinePayment::may_activate( OfflinePayment::ID, 55, 1, true, OfflinePayment::sign( 56, 1, self::SECRET ), self::SECRET ) );
		// Signed by someone who is not (or no longer) allowed to manage subscriptions.
		$this->assertFalse( OfflinePayment::may_activate( OfflinePayment::ID, 55, 9, false, OfflinePayment::sign( 55, 9, self::SECRET ), self::SECRET ) );
	}

	public function test_an_offline_order_made_by_an_admin_activates(): void {
		$signature = OfflinePayment::sign( 55, 1, self::SECRET );
		$this->assertTrue( OfflinePayment::may_activate( OfflinePayment::ID, 55, 1, true, $signature, self::SECRET ) );
	}

	public function test_other_payment_methods_are_not_affected(): void {
		$this->assertTrue( OfflinePayment::may_activate( 'razorpay', 55, 0, false, '', self::SECRET ) );
	}

	public function test_a_manual_pack_activates_exactly_once_however_many_payment_events_fire(): void {
		$kit = new \Pazhamei\Tests\Fakes\TestKit( '2026-11-27 10:00:00' );

		// WooCommerce fires payment_complete, then processing, then completed for the same order line.
		$first  = $kit->buy( 7, 'D6', 'VEG', '2026-11-30', 4242 );
		$second = $kit->buy( 7, 'D6', 'VEG', '2026-11-30', 4242 );
		$third  = $kit->buy( 7, 'D6', 'VEG', '2026-11-30', 4242 );

		$this->assertSame( $first->id, $second->id );
		$this->assertSame( $first->id, $third->id );
		$this->assertCount( 1, $kit->engine->stores->subscriptions->for_customer( 7 ) );
		$this->assertCount( 6, $kit->meals( 7 ), 'No second set of days' );
	}
}
