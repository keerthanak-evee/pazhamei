<?php
/**
 * Tests for the admin portal's Plans, Coupons and capability rules (/manage step 2).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\CouponInput;
use Pazhamei\Domain\PlanSettingsInput;
use Pazhamei\Domain\Plans;
use Pazhamei\Install\Roles;
use PHPUnit\Framework\TestCase;

/**
 * Plan texts, coupon input and who may change settings.
 */
final class ManageSettingsTest extends TestCase {

	protected function tearDown(): void {
		Plans::override( array() );
	}

	public function test_admin_plan_names_and_texts_replace_the_starting_ones(): void {
		$this->assertSame( 'The Weekly Table', Plans::all()[ Plans::D6 ]['name'] );
		Plans::override( array( 'D6' => array( 'name' => 'Weekday Pack', 'summary' => '  ', 'code' => 'HACK' ) ) );
		$plan = Plans::all()[ Plans::D6 ];
		$this->assertSame( 'Weekday Pack', $plan['name'] );
		$this->assertSame( 'Six lunches for a Monday-to-Saturday working week.', $plan['summary'], 'an empty text keeps the starting one' );
		$this->assertSame( 'D6', $plan['code'], 'only the name and short text can be overridden' );
		$this->assertSame( 'The Monthly Tradition', Plans::all()[ Plans::D26 ]['name'] );
	}

	public function test_product_titles_follow_the_admin_plan_names(): void {
		$options = array( 'VEG' => 'Veg', 'NONVEG' => 'Non-Veg', 'MIXED' => 'Mixed' );
		$before  = Plans::product_titles( $options );
		$this->assertSame( 'The Weekly Table – 6-day plan (6 lunches)', $before['D6']['product'] );
		$this->assertSame( 'The Weekly Table – 6-day plan (6 lunches) - Non-Veg', $before['D6']['variations']['NONVEG'] );

		Plans::override( array( 'D6' => array( 'name' => 'Weekday Pack' ) ) );
		$after = Plans::product_titles( $options );
		$this->assertSame( 'Weekday Pack – 6-day plan (6 lunches)', $after['D6']['product'] );
		$this->assertSame( 'Weekday Pack – 6-day plan (6 lunches) - Veg', $after['D6']['variations']['VEG'] );
		$this->assertSame( $before['D26'], $after['D26'], 'other plans keep their titles' );
		$this->assertSame( 'Weekday Pack – 6-day plan (6 lunches)', Plans::product_title( Plans::D6 ) );
	}

	public function test_plan_settings_accept_good_values(): void {
		$names = array( 'TRIAL' => 'Taster', 'D6' => 'Week', 'D26' => 'Month' );
		$sums  = array( 'TRIAL' => 'One lunch', 'D6' => 'Six lunches', 'D26' => 'A month' );
		$r     = PlanSettingsInput::check( array( 'name' => $names, 'summary' => $sums, 'max_lunches' => '5', 'start_max_days' => '30' ) );
		$this->assertSame( array(), $r['errors'] );
		$this->assertSame( 5, $r['max_lunches'] );
		$this->assertSame( 'Week', $r['texts']['D6']['name'] );
	}

	public function test_plan_settings_refuse_bad_values(): void {
		$r = PlanSettingsInput::check( array( 'name' => array( 'TRIAL' => '', 'D6' => str_repeat( 'x', 61 ), 'D26' => '<b>ok</b>' ), 'summary' => array(), 'max_lunches' => '0', 'start_max_days' => '91' ) );
		foreach ( array( 'name.TRIAL', 'name.D6', 'summary.D26', 'max_lunches', 'start_max_days' ) as $key ) {
			$this->assertArrayHasKey( $key, $r['errors'], $key );
		}
		$this->assertArrayNotHasKey( 'name.D26', $r['errors'] );
		$this->assertSame( 'ok', $r['texts']['D26']['name'], 'tags are stripped' );
		$this->assertArrayHasKey( 'max_lunches', PlanSettingsInput::check( array( 'max_lunches' => (string) ( Plans::MAX_QUANTITY + 1 ) ) )['errors'] );
	}

	public function test_a_good_coupon_is_cleaned(): void {
		$r = CouponInput::check( array( 'code' => ' welcome10 ', 'type' => 'percent', 'amount' => '10', 'expiry' => '2026-12-31', 'usage_limit' => '', 'per_user_limit' => '1', 'plans' => array( 'D6', 'D6' ) ), '2026-12-21' );
		$this->assertSame( array(), $r['errors'] );
		$this->assertSame( 'WELCOME10', $r['values']['code'] );
		$this->assertSame( 0, $r['values']['usage_limit'] );
		$this->assertSame( 1, $r['values']['per_user_limit'] );
		$this->assertSame( array( 'D6' ), $r['values']['plans'] );
	}

	public function test_bad_coupons_are_refused(): void {
		$bad = array(
			'code'   => array( 'code' => 'A B', 'type' => 'percent', 'amount' => '5' ),
			'type'   => array( 'code' => 'ABC', 'type' => 'fixed_product', 'amount' => '5' ),
			'amount' => array( 'code' => 'ABC', 'type' => 'percent', 'amount' => '101' ),
			'expiry' => array( 'code' => 'ABC', 'type' => 'fixed', 'amount' => '50', 'expiry' => '2026-12-20' ),
			'plans'  => array( 'code' => 'ABC', 'type' => 'fixed', 'amount' => '50', 'plans' => array( 'D99' ) ),
		);
		foreach ( $bad as $key => $input ) {
			$this->assertArrayHasKey( $key, CouponInput::check( $input, '2026-12-21' )['errors'], $key );
		}
		$this->assertArrayHasKey( 'amount', CouponInput::check( array( 'code' => 'ABC', 'type' => 'fixed', 'amount' => '0' ), '2026-12-21' )['errors'] );
		$this->assertArrayNotHasKey( 'expiry', CouponInput::check( array( 'code' => 'ABC', 'type' => 'fixed', 'amount' => '50', 'expiry' => '2026-12-21' ), '2026-12-21' )['errors'], 'today is fine' );
	}

	public function test_settings_capabilities_belong_to_admins_only(): void {
		$this->assertContains( 'pz_manage_settings', Roles::all_caps() );
		$this->assertNotContains( 'pz_manage_settings', Roles::KITCHEN_CAPS );
		$this->assertNotContains( 'pz_manage_settings', Roles::CUSTOMER_CAPS );
		$this->assertNotContains( 'pz_manage_subscriptions', Roles::KITCHEN_CAPS );
	}
}
