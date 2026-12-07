<?php
/**
 * Tests for MenuRotation: which template week a date uses.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\MenuRotation;
use PHPUnit\Framework\TestCase;

/**
 * Rotation week calculation.
 */
final class MenuRotationTest extends TestCase {

	private const ANCHOR = '2026-11-30'; // A Monday: week 1.

	public function test_one_week_rotation_is_always_week_1(): void {
		foreach ( array( '2026-11-30', '2026-12-09', '2027-03-01', '2026-01-05' ) as $date ) {
			$this->assertSame( 1, MenuRotation::week_for( $date, self::ANCHOR, 1 ), $date );
		}
	}

	public function test_three_weeks_turn_and_start_again(): void {
		$this->assertSame( 1, MenuRotation::week_for( '2026-11-30', self::ANCHOR, 3 ) );
		$this->assertSame( 1, MenuRotation::week_for( '2026-12-05', self::ANCHOR, 3 ), 'Saturday of the same week' );
		$this->assertSame( 2, MenuRotation::week_for( '2026-12-07', self::ANCHOR, 3 ) );
		$this->assertSame( 3, MenuRotation::week_for( '2026-12-16', self::ANCHOR, 3 ) );
		$this->assertSame( 1, MenuRotation::week_for( '2026-12-21', self::ANCHOR, 3 ), 'Back to week 1' );
	}

	public function test_a_sunday_belongs_to_the_week_before_it(): void {
		$this->assertSame( 1, MenuRotation::week_for( '2026-12-06', self::ANCHOR, 2 ) );
		$this->assertSame( 2, MenuRotation::week_for( '2026-12-07', self::ANCHOR, 2 ) );
	}

	public function test_the_anchor_can_be_any_day_of_its_week(): void {
		$this->assertSame( 2, MenuRotation::week_for( '2026-12-07', '2026-12-03', 2 ), 'Anchor on a Thursday still makes 30 Nov–5 Dec week 1' );
	}

	public function test_dates_before_the_anchor_count_backwards(): void {
		$this->assertSame( 4, MenuRotation::week_for( '2026-11-23', self::ANCHOR, 4 ) );
		$this->assertSame( 3, MenuRotation::week_for( '2026-11-16', self::ANCHOR, 4 ) );
	}

	public function test_weeks_are_kept_between_1_and_4(): void {
		$this->assertSame( 1, MenuRotation::clamp_weeks( 0 ) );
		$this->assertSame( 4, MenuRotation::clamp_weeks( 9 ) );
		$this->assertSame( 2, MenuRotation::clamp_weeks( '2' ) );
		$this->assertSame( 2, MenuRotation::week_for( '2026-12-07', self::ANCHOR, 7 ), '7 is read as 4' );
	}

	public function test_a_missing_anchor_means_week_1(): void {
		$this->assertSame( 1, MenuRotation::week_for( '2026-12-07', '', 3 ) );
	}
}
