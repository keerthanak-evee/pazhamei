<?php
/**
 * OrderRules and DeliveryQuote (21 Dec 2026): one plan length, lunch limit,
 * trial alone, per-lunch display rounding, the builder's count clamp, the
 * coupon on meals only, and the delivery line.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\DeliveryQuote;
use Pazhamei\Domain\OrderRules;
use PHPUnit\Framework\TestCase;

/**
 * Order contents and totals.
 */
final class OrderRulesTest extends TestCase {

	private function lines( string $code, array $mix ): array {
		$out = array();
		foreach ( $mix as $type => $quantity ) {
			$out[] = array( 'plan_code' => $code, 'meal_type' => $type, 'quantity' => $quantity );
		}
		return $out;
	}

	public function test_mixed_types_in_one_order(): void {
		$this->assertSame( array(), OrderRules::errors( $this->lines( 'D6', array( 'VEG' => 2, 'NONVEG' => 1 ) ), 5, false ) );
		$this->assertSame( 3, OrderRules::lunches( $this->lines( 'D6', array( 'VEG' => 2, 'NONVEG' => 1 ) ) ) );
		$this->assertSame( array( 'VEG' => 2, 'NONVEG' => 1 ), OrderRules::mix( $this->lines( 'D6', array( 'NONVEG' => 1, 'VEG' => 2 ) ) ) );
	}

	public function test_one_plan_length(): void {
		$lines = array_merge( $this->lines( 'D6', array( 'VEG' => 1 ) ), $this->lines( 'D26', array( 'VEG' => 1 ) ) );
		$this->assertSame( array( OrderRules::ONE_PLAN_LENGTH ), OrderRules::errors( $lines, 5, false ) );
	}

	public function test_lunch_limit(): void {
		$this->assertSame( array(), OrderRules::errors( $this->lines( 'D26', array( 'VEG' => 5 ) ), 5, false ) );
		$this->assertSame( array( 'You’ve reached the limit of 5 meals per order.' ), OrderRules::errors( $this->lines( 'D26', array( 'VEG' => 5, 'MIXED' => 1 ) ), 5, false ) );
		$this->assertSame( array( OrderRules::NO_LUNCH ), OrderRules::errors( $this->lines( 'D6', array( 'VEG' => 0 ) ), 5, false ) );
		$this->assertSame( array(), OrderRules::errors( array(), 5, false ), 'Not a plan order' );
	}

	public function test_unknown_type_or_plan(): void {
		$this->assertNotEmpty( OrderRules::errors( $this->lines( 'D6', array( 'VEGAN' => 1 ) ), 5, false ) );
		$this->assertNotEmpty( OrderRules::errors( $this->lines( 'D99', array( 'VEG' => 1 ) ), 5, false ) );
	}

	public function test_trial_rules(): void {
		$this->assertSame( array( OrderRules::TRIAL_OFF ), OrderRules::errors( $this->lines( 'TRIAL', array( 'VEG' => 1 ) ), 5, false ) );
		$this->assertSame( array(), OrderRules::errors( $this->lines( 'TRIAL', array( 'VEG' => 1 ) ), 5, true ) );
		$this->assertSame( array( OrderRules::TRIAL_ALONE ), OrderRules::errors( $this->lines( 'TRIAL', array( 'VEG' => 2 ) ), 5, true ) );
		$this->assertSame( array( OrderRules::TRIAL_ALONE ), OrderRules::errors( $this->lines( 'TRIAL', array( 'VEG' => 1, 'MIXED' => 1 ) ), 5, true ) );
	}

	public function test_changing_the_plan_length_keeps_counts_where_allowed(): void {
		$this->assertSame( array( 'VEG' => 2, 'NONVEG' => 1, 'MIXED' => 0 ), OrderRules::clamp( array( 'VEG' => 2, 'NONVEG' => 1 ), 'D26', 5 ) );
		$this->assertSame( array( 'VEG' => 1, 'NONVEG' => 0, 'MIXED' => 0 ), OrderRules::clamp( array( 'VEG' => 2, 'NONVEG' => 1 ), 'TRIAL', 5 ), 'Trial caps the total at 1' );
		$this->assertSame( array( 'VEG' => 0, 'NONVEG' => 1, 'MIXED' => 0 ), OrderRules::clamp( array( 'NONVEG' => 3 ), 'TRIAL', 5 ) );
		$this->assertSame( array( 'VEG' => 3, 'NONVEG' => 0, 'MIXED' => 0 ), OrderRules::clamp( array( 'VEG' => 9 ), 'D6', 3 ) );
	}

	public function test_per_lunch_price_is_rounded_to_the_rupee_for_display(): void {
		$this->assertSame( 140, OrderRules::per_lunch( 3640, 26 ) );
		$this->assertSame( 150, OrderRules::per_lunch( 900, 6 ) );
		$this->assertSame( 155, OrderRules::per_lunch( 4030, 26 ), '155.0 exactly' );
		$this->assertSame( 167, OrderRules::per_lunch( 1000, 6 ), '166.67 rounds up' );
		$this->assertSame( 167, OrderRules::per_lunch( 999, 6 ), '166.5 rounds half up' );
		$this->assertSame( 0, OrderRules::per_lunch( 0, 1 ), 'Free trial' );
	}

	public function test_coupon_applies_to_meals_only(): void {
		$totals = OrderRules::totals( 11960, 1196, 520 ); // 10 % off the meals of a 26-day order, ₹20 a day delivery.
		$this->assertSame( 10764.0, $totals['meal_total'] );
		$this->assertSame( 520.0, $totals['delivery'] );
		$this->assertSame( 11284.0, $totals['total'] );

		$capped = OrderRules::totals( 900, 5000, 120 ); // A coupon bigger than the meals.
		$this->assertSame( 900.0, $capped['discount'] );
		$this->assertSame( 120.0, $capped['total'], 'Delivery is still charged in full' );
	}

	public function test_delivery_quote(): void {
		$area  = array( 'pincode' => '600999', 'area' => 'TEST Porur', 'charge_per_day' => 20 );
		$quote = DeliveryQuote::for_pincode( '600999', $area, 26 );
		$this->assertTrue( $quote['served'] );
		$this->assertSame( 520, $quote['total'] );
		$this->assertSame( 'Delivery to TEST Porur · 26 days × ₹20', $quote['label'] );
		$this->assertSame( 'Delivery to TEST Porur · 1 day × ₹20', DeliveryQuote::for_pincode( '600999', $area, 1 )['label'] );
		$this->assertSame( 'Delivery to Guindy · free', DeliveryQuote::label( 'Guindy', 6, 0 ) );

		$none = DeliveryQuote::for_pincode( '600123', null, 6 );
		$this->assertFalse( $none['served'] );
		$this->assertSame( 'We don’t deliver to 600123 yet. Please use another delivery address, or talk to the kitchen.', $none['message'] );

		$this->assertTrue( DeliveryQuote::matches( 520.0, 520 ) );
		$this->assertFalse( DeliveryQuote::matches( 0.0, 520 ), 'A removed or changed charge is refused' );
	}
}
