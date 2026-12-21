<?php
/**
 * Tests for MenuDrafts: weekly template → draft menus for real dates.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\MenuDrafts;
use PHPUnit\Framework\TestCase;

/**
 * Template → draft generation.
 */
final class MenuDraftsTest extends TestCase {

	private const ANCHOR = '2026-11-30';

	/**
	 * One template cell.
	 */
	private static function cell( int $week, int $weekday, string $type, string $slot, int $meal ): array {
		return array(
			'rotation_week' => $week,
			'weekday'       => $weekday,
			'meal_type'     => $type,
			'slot'          => $slot,
			'meal_id'       => $meal,
		);
	}

	public function test_a_weekday_becomes_one_menu_per_meal_type_in_plate_order(): void {
		$cells = array(
			self::cell( 1, 1, 'VEG', 'gravy', 12 ),
			self::cell( 1, 1, 'VEG', 'grain', 11 ),
			self::cell( 1, 1, 'NONVEG', 'protein', 21 ),
		);
		$plan  = MenuDrafts::plan( array( '2026-12-07' ), $cells, array(), self::ANCHOR, 1 );

		$this->assertCount( 2, $plan, 'Mixed has no template meals, so no menu' );
		$this->assertSame( array( 'date' => '2026-12-07', 'meal_type' => 'VEG', 'items' => array( 'grain' => 11, 'gravy' => 12 ), 'photo_id' => 0 ), $plan[0] );
		$this->assertSame( 'NONVEG', $plan[1]['meal_type'] );
	}

	public function test_the_template_lunch_photo_is_copied_into_the_draft(): void {
		$cells  = array( self::cell( 1, 1, 'VEG', 'grain', 11 ), self::cell( 1, 1, 'NONVEG', 'protein', 21 ), self::cell( 2, 1, 'VEG', 'grain', 12 ) );
		$photos = array( 1 => array( 1 => array( 'VEG' => 501 ) ), 2 => array( 1 => array( 'VEG' => 502 ) ) );
		$plan   = MenuDrafts::plan( array( '2026-11-30', '2026-12-07' ), $cells, array(), self::ANCHOR, 2, array(), $photos );

		$this->assertSame( array( 501, 0, 502 ), array_column( $plan, 'photo_id' ), 'Rotation week 1 Veg, week 1 Non-Veg (no photo), week 2 Veg' );
	}
	public function test_each_date_uses_its_own_weekday(): void {
		$cells = array( self::cell( 1, 1, 'VEG', 'grain', 11 ), self::cell( 1, 6, 'VEG', 'grain', 16 ) );
		$plan  = MenuDrafts::plan( array( '2026-12-07', '2026-12-08', '2026-12-12' ), $cells, array(), self::ANCHOR, 1 );

		$this->assertSame( array( '2026-12-07', '2026-12-12' ), array_column( $plan, 'date' ), 'Tuesday has no template meals' );
		$this->assertSame( 16, $plan[1]['items']['grain'] );
	}

	public function test_the_rotation_week_picks_the_template_week(): void {
		$cells = array( self::cell( 1, 1, 'VEG', 'grain', 11 ), self::cell( 2, 1, 'VEG', 'grain', 99 ) );
		$plan  = MenuDrafts::plan( array( '2026-11-30', '2026-12-07', '2026-12-14' ), $cells, array(), self::ANCHOR, 2 );

		$this->assertSame( array( 11, 99, 11 ), array_map( static fn( $m ) => $m['items']['grain'], $plan ) );
	}

	public function test_existing_menus_are_never_overwritten(): void {
		$cells    = array( self::cell( 1, 1, 'VEG', 'grain', 11 ), self::cell( 1, 1, 'MIXED', 'grain', 31 ) );
		$existing = array( '2026-12-07' => array( 'VEG' => true ) );
		$plan     = MenuDrafts::plan( array( '2026-12-07' ), $cells, $existing, self::ANCHOR, 1 );

		$this->assertSame( array( 'MIXED' ), array_column( $plan, 'meal_type' ) );
	}

	public function test_sundays_are_skipped(): void {
		$cells = array( self::cell( 1, 1, 'VEG', 'grain', 11 ) );
		$this->assertSame( array(), MenuDrafts::plan( array( '2026-12-06' ), $cells, array(), self::ANCHOR, 1 ) );
	}

	public function test_unavailable_meals_are_left_out(): void {
		$cells = array( self::cell( 1, 1, 'VEG', 'grain', 11 ), self::cell( 1, 1, 'VEG', 'gravy', 12 ) );
		$plan  = MenuDrafts::plan( array( '2026-12-07' ), $cells, array(), self::ANCHOR, 1, array( 12 ) );

		$this->assertSame( array( 'grain' => 11 ), $plan[0]['items'] );
	}

	public function test_running_twice_with_the_first_result_saved_adds_nothing(): void {
		$cells    = array( self::cell( 1, 1, 'VEG', 'grain', 11 ) );
		$first    = MenuDrafts::plan( array( '2026-12-07' ), $cells, array(), self::ANCHOR, 1 );
		$existing = array();
		foreach ( $first as $menu ) {
			$existing[ $menu['date'] ][ $menu['meal_type'] ] = true;
		}
		$this->assertSame( array(), MenuDrafts::plan( array( '2026-12-07' ), $cells, $existing, self::ANCHOR, 1 ) );
	}

	public function test_bad_slots_and_empty_cells_are_ignored(): void {
		$cells = array( self::cell( 1, 1, 'VEG', 'dessert', 11 ), self::cell( 1, 1, 'VEG', 'grain', 0 ) );
		$this->assertSame( array(), MenuDrafts::plan( array( '2026-12-07' ), $cells, array(), self::ANCHOR, 1 ) );
	}
}
