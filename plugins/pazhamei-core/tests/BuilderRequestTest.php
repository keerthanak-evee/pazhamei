<?php
/**
 * Tests for Domain\BuilderRequest: what the order builder sends, made safe.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\BuilderRequest;
use Pazhamei\Domain\OrderRules;
use PHPUnit\Framework\TestCase;

/**
 * Order builder requests: plan value, lunches per meal type, the limit and the trial.
 */
final class BuilderRequestTest extends TestCase {

	public function test_a_good_order_has_no_errors(): void {
		$r = BuilderRequest::read( '6-day', array( 'VEG' => 2, 'NONVEG' => 1 ), 5, null );
		$this->assertSame( 'D6', $r['plan_code'] );
		$this->assertSame( 6, $r['days'] );
		$this->assertSame( array( 'VEG' => 2, 'NONVEG' => 1 ), $r['mix'] );
		$this->assertSame( 3, $r['lunches'] );
		$this->assertSame( array(), $r['errors'] );
	}

	public function test_unknown_plan_is_refused(): void {
		$r = BuilderRequest::read( '12-day', array( 'VEG' => 1 ), 5, null );
		$this->assertSame( '', $r['plan_code'] );
		$this->assertSame( array( BuilderRequest::NO_PLAN ), $r['errors'] );
	}

	public function test_no_lunch_is_refused(): void {
		$r = BuilderRequest::read( '26-day', array( 'VEG' => 0 ), 5, null );
		$this->assertSame( array( OrderRules::NO_LUNCH ), $r['errors'] );
	}

	public function test_more_than_the_limit_is_refused(): void {
		$r = BuilderRequest::read( '6-day', array( 'VEG' => 4, 'MIXED' => 2 ), 5, null );
		$this->assertContains( OrderRules::limit_message( 5 ), $r['errors'] );
	}

	public function test_the_limit_follows_the_setting(): void {
		$this->assertSame( array(), BuilderRequest::read( '6-day', array( 'VEG' => 7 ), 8, null )['errors'] );
		$this->assertContains( OrderRules::limit_message( 2 ), BuilderRequest::read( '6-day', array( 'VEG' => 3 ), 2, null )['errors'] );
	}

	public function test_tampered_values_are_cleaned(): void {
		$r = BuilderRequest::read( '6-day', array( 'VEG' => -3, 'NONVEG' => '2', 'MIXED' => 'lots', 'FISH' => 4 ), 5, null );
		$this->assertSame( array( 'NONVEG' => 2 ), $r['mix'] );
		$this->assertSame( 2, $r['lunches'] );
		$this->assertSame( array(), $r['errors'] );

		$r = BuilderRequest::read( '6-day', 'VEG=5', 5, null );
		$this->assertSame( array( OrderRules::NO_LUNCH ), $r['errors'] );
	}

	public function test_trial_is_one_lunch(): void {
		$this->assertSame( array(), BuilderRequest::read( 'trial', array( 'MIXED' => 1 ), 5, null )['errors'] );
		$this->assertContains( OrderRules::TRIAL_ALONE, BuilderRequest::read( 'trial', array( 'VEG' => 2 ), 5, null )['errors'] );
		$this->assertContains( OrderRules::TRIAL_ALONE, BuilderRequest::read( 'trial', array( 'VEG' => 1, 'NONVEG' => 1 ), 5, null )['errors'] );
	}

	public function test_trial_refused_with_its_reason(): void {
		$r = BuilderRequest::read( 'trial', array( 'VEG' => 1 ), 5, 'You have already had a trial.' );
		$this->assertSame( array( 'You have already had a trial.' ), $r['errors'] );

		$r = BuilderRequest::read( 'trial', array( 'VEG' => 1 ), 5, OrderRules::TRIAL_OFF );
		$this->assertSame( array( OrderRules::TRIAL_OFF ), $r['errors'] );
	}
}
