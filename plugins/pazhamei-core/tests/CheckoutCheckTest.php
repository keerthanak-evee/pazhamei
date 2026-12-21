<?php
/**
 * Tests for CheckoutCheck: sign-in, the order rules (one plan length, lunch
 * limit, trial alone), start date (rule 4, renewals, open-ended pause),
 * served pincodes, trial rules (rule 10) and the paused notice.
 *
 * Clock: Friday 27 Nov 2026, 10:00 IST. 30 Nov is a Monday.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\OrderRules;
use Pazhamei\Domain\StartDate;
use Pazhamei\Services\CheckoutCheck;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Checkout rules.
 */
final class CheckoutCheckTest extends TestCase {

	/**
	 * Order lines: [ 'D6' => [ 'VEG' => 2, 'NONVEG' => 1 ] ] or a plain list of codes (1 Veg each).
	 *
	 * @param array<int|string, mixed> $spec Lines.
	 * @return array<int, array{plan_code: string, meal_type: string, quantity: int}>
	 */
	public static function lines( array $spec ): array {
		$lines = array();
		foreach ( $spec as $key => $value ) {
			if ( is_string( $value ) ) {
				$lines[] = array( 'plan_code' => $value, 'meal_type' => 'VEG', 'quantity' => 1 );
				continue;
			}
			foreach ( $value as $type => $quantity ) {
				$lines[] = array( 'plan_code' => (string) $key, 'meal_type' => $type, 'quantity' => $quantity );
			}
		}
		return $lines;
	}

	private function errors( TestKit $kit, int $customer, array $spec, string $start ): array {
		return CheckoutCheck::errors( $kit->engine, $customer, self::lines( $spec ), $start, '9123456789', '600002', '22 Temple Road' );
	}

	public function test_valid_plan_order_passes(): void {
		$this->assertSame( array(), $this->errors( new TestKit(), 7, array( 'D6' ), '2026-11-30' ) );
		$this->assertSame( array(), $this->errors( new TestKit(), 7, array( 'D6' => array( 'VEG' => 2, 'NONVEG' => 1 ) ), '2026-11-30' ), 'Several lunches, mixed types' );
	}

	public function test_checkout_delivers_only_to_served_pincodes(): void {
		$kit = new TestKit();
		$this->assertSame(
			array( 'Sorry, we don’t deliver to 600099 yet. Talk to the kitchen and we’ll let you know when we do.' ),
			CheckoutCheck::errors( $kit->engine, 7, self::lines( array( 'D6' ) ), '2026-11-30', '9123456789', '600099', '22 Temple Road' )
		);

		// Owner, 21 Dec 2026: with no delivery areas at all, checkout serves nobody.
		$kit->engine->config->delivery_pincodes = array();
		$this->assertCount( 1, $this->errors( $kit, 7, array( 'D6' ), '2026-11-30' ) );
	}

	public function test_non_plan_orders_are_ignored(): void {
		$this->assertSame( array(), $this->errors( new TestKit(), 0, array(), '' ) );
	}

	public function test_guests_must_sign_in(): void {
		$this->assertStringContainsString( 'sign in', $this->errors( new TestKit(), 0, array( 'D6' ), '2026-11-30' )[0] );
	}

	public function test_one_plan_length_per_order(): void {
		$this->assertContains( OrderRules::ONE_PLAN_LENGTH, $this->errors( new TestKit(), 7, array( 'D6', 'D26' ), '2026-11-30' ) );
		$this->assertContains( OrderRules::ONE_PLAN_LENGTH, $this->errors( new TestKit(), 7, array( 'D6' => array( 'VEG' => 1 ), 'D26' => array( 'NONVEG' => 1 ) ), '2026-11-30' ) );
	}

	public function test_lunch_limit_and_tampered_quantity(): void {
		$kit = new TestKit();
		$this->assertSame( array(), $this->errors( $kit, 7, array( 'D6' => array( 'VEG' => 3, 'MIXED' => 2 ) ), '2026-11-30' ), 'Exactly 5' );
		$this->assertContains( OrderRules::limit_message( 5 ), $this->errors( $kit, 7, array( 'D6' => array( 'VEG' => 5, 'NONVEG' => 1 ) ), '2026-11-30' ) );
		$this->assertContains( OrderRules::limit_message( 5 ), $this->errors( $kit, 7, array( 'D26' => array( 'VEG' => 99 ) ), '2026-11-30' ), 'A tampered quantity' );
		$this->assertContains( OrderRules::NO_LUNCH, $this->errors( $kit, 7, array( 'D6' => array( 'VEG' => 0 ) ), '2026-11-30' ) );

		$kit->engine->config->max_lunches = 3; // The admin setting.
		$this->assertContains( OrderRules::limit_message( 3 ), $this->errors( $kit, 7, array( 'D6' => array( 'VEG' => 2, 'NONVEG' => 2 ) ), '2026-11-30' ) );
	}

	public function test_start_date_must_be_valid(): void {
		$this->assertNotEmpty( $this->errors( new TestKit(), 7, array( 'D6' ), '2026-11-29' ), 'Sunday' );
		$this->assertNotEmpty( $this->errors( new TestKit(), 7, array( 'D6' ), '' ), 'Missing' );
		$this->assertNotEmpty( $this->errors( new TestKit(), 7, array( 'D6' ), '2026-11-27' ), 'Today: a tampered date is refused' );
		$this->assertNotEmpty( $this->errors( new TestKit(), 7, array( 'D6' ), '2026-12-29' ), 'More than 30 days ahead' );
		$this->assertSame( array(), $this->errors( new TestKit(), 7, array( 'D6' ), '2026-12-26' ), 'A Saturday 29 days ahead' );
	}

	public function test_the_cutoff_can_pass_while_on_the_page(): void {
		$kit = new TestKit( '2026-11-29 19:59:00' ); // Sunday, one minute before Monday's cut-off.
		$this->assertSame( array(), $this->errors( $kit, 7, array( 'D6' ), '2026-11-30' ) );

		$kit->at( '2026-11-29 20:01:00' ); // They press Pay two minutes later.
		$errors = $this->errors( $kit, 7, array( 'D6' ), '2026-11-30' );
		$this->assertSame( array( 'That start date is too late to change. The earliest start is 1 Dec 2026.' ), $errors );
	}

	public function test_renewal_starts_after_the_current_plans(): void {
		$kit = new TestKit();
		$kit->buy_order( 7, 'D6', array( 'VEG' => 2, 'NONVEG' => 1 ) ); // 30 Nov – 5 Dec.

		$errors = $this->errors( $kit, 7, array( 'D26' => array( 'MIXED' => 1 ) ), '2026-12-03' );
		$this->assertSame( array( 'Your current plan has lunches until 6 Dec 2026. The new plan can start from 7 Dec 2026.' ), $errors );
		$this->assertSame( array(), $this->errors( $kit, 7, array( 'D26' => array( 'MIXED' => 1 ) ), '2026-12-07' ) );
		$this->assertSame( '2026-12-07', CheckoutCheck::start_window( $kit->engine, 7 )['not_before'] );
	}

	public function test_open_ended_pause_needs_no_start_date(): void {
		$kit = new TestKit();
		$kit->buy( 7, 'D6' );
		$kit->engine->pauses()->pause( 7, '2026-12-01', null, $kit->customer( 7 ) );

		$this->assertSame( 'after_resume', CheckoutCheck::start_window( $kit->engine, 7 )['mode'] );
		$this->assertSame( array(), $this->errors( $kit, 7, array( 'D6' ), '' ), 'Owner, 21 Dec 2026: the date check is skipped' );
	}

	public function test_trial_needs_the_switch_eligibility_and_is_alone(): void {
		$kit = new TestKit();
		$this->assertContains( OrderRules::TRIAL_OFF, $this->errors( $kit, 7, array( 'TRIAL' ), '2026-11-30' ) );

		$kit->engine->config->trial_enabled = true;
		$this->assertSame( array(), $this->errors( $kit, 7, array( 'TRIAL' ), '2026-11-30' ) );
		$this->assertContains( OrderRules::TRIAL_ALONE, $this->errors( $kit, 7, array( 'TRIAL' => array( 'VEG' => 2 ) ), '2026-11-30' ) );
		$this->assertContains( OrderRules::TRIAL_ALONE, $this->errors( $kit, 7, array( 'TRIAL' => array( 'VEG' => 1, 'NONVEG' => 1 ) ), '2026-11-30' ) );

		$kit->buy( 7, 'TRIAL', 'VEG', '2026-11-30', null, '9123456789', '600002', '22 Temple Road' );
		$this->assertContains( 'You have already had a trial.', $this->errors( $kit, 7, array( 'TRIAL' ), '2026-12-01' ) );
		$this->assertNotEmpty( $this->errors( $kit, 8, array( 'TRIAL' ), '2026-12-01' ), 'Same mobile and address, other account' );
	}

	public function test_paused_notice(): void {
		$kit = new TestKit();
		$kit->buy( 7, 'D6' );
		$this->assertNull( CheckoutCheck::paused_notice( $kit->engine, 7 ) );

		$kit->engine->pauses()->pause( 7, '2026-12-01', null, $kit->customer( 7 ) );
		$this->assertSame( 'Your plan is paused. Resume it to start your new pack.', CheckoutCheck::paused_notice( $kit->engine, 7 ) );
	}

	public function test_end_date_shown_under_the_start_date(): void {
		$kit = new TestKit();
		$cal = $kit->engine->calendar();
		$this->assertSame( '2026-12-05', StartDate::end_date( '2026-11-30', 6, $cal ) );
		$this->assertSame( '2026-12-25', StartDate::end_date( '2026-11-30', 23, $cal ) );
		$this->assertSame( '2026-12-29', StartDate::end_date( '2026-11-30', 26, $cal ) );
		$this->assertSame( '2026-11-30', StartDate::end_date( '2026-11-30', 1, $cal ) );
	}
}
