<?php
/**
 * Tests for the order summary heading.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\PlanHeading;
use PHPUnit\Framework\TestCase;

/**
 * "6-day plan" and "3 lunches a day · 18 lunches", as in the order builder.
 */
final class PlanHeadingTest extends TestCase {

	public function test_plan_label(): void {
		$this->assertSame( '6-day plan', PlanHeading::plan( 6 ) );
		$this->assertSame( '26-day plan', PlanHeading::plan( 26 ) );
	}

	public function test_lunch_count(): void {
		$this->assertSame( '3 lunches a day · 18 lunches', PlanHeading::count( 3, 6 ) );
		$this->assertSame( '1 lunch a day · 26 lunches', PlanHeading::count( 1, 26 ) );
		$this->assertSame( '1 lunch', PlanHeading::count( 1, 1 ), 'Trial' );
	}
}
