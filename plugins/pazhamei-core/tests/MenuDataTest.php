<?php
/**
 * Tests for the real-menu data file the importer reads (design/menu-plan-page/menu-data.json).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\MealSlots;
use PHPUnit\Framework\TestCase;

/**
 * Four rotation weeks x six days x three meal types, five dishes each.
 */
final class MenuDataTest extends TestCase {

	public function test_every_week_day_and_meal_type_has_five_dishes_with_calories(): void {
		$file = dirname( __DIR__, 3 ) . '/design/menu-plan-page/menu-data.json';
		if ( ! is_readable( $file ) ) {
			$this->markTestSkipped( 'The design folder is not here.' );
		}
		$days = json_decode( (string) file_get_contents( $file ), true )['days'];
		$this->assertCount( 72, $days );
		$seen = array();
		foreach ( $days as $day ) {
			$seen[ $day['type'] . $day['week'] . $day['weekday'] ] = true;
			$this->assertSame( array_keys( MealSlots::ALL ), array_column( $day['dishes'], 'slot' ) );
			$this->assertSame( $day['total'], array_sum( array_column( $day['dishes'], 'kcal' ) ), 'The day total is the sum of its dishes' );
			foreach ( $day['dishes'] as $dish ) {
				$this->assertNotSame( '', trim( $dish['name'] ) );
				$this->assertGreaterThan( 0, $dish['kcal'] );
			}
			$this->assertFileExists( dirname( $file ) . '/photos/' . strtolower( $day['type'] ) . "-w{$day['week']}-d{$day['weekday']}.webp" );
		}
		$this->assertCount( 72, $seen, 'No day appears twice' );
	}
}
