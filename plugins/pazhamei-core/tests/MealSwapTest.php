<?php
/**
 * Tests for MealSwap: replacing an unavailable meal on future menus.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\MealSwap;
use PHPUnit\Framework\TestCase;

/**
 * The unavailable-meal swap.
 */
final class MealSwapTest extends TestCase {

	/**
	 * A meal as the swap sees it.
	 */
	private static function meal( int $id, string $slot = 'gravy', array $types = array( 'VEG', 'MIXED' ), bool $unavailable = false ): array {
		return array(
			'id'          => $id,
			'slot'        => $slot,
			'types'       => $types,
			'unavailable' => $unavailable,
		);
	}

	public function test_a_same_slot_suitable_meal_is_accepted(): void {
		$this->assertSame( '', MealSwap::refusal( self::meal( 1, 'gravy', array(), true ), self::meal( 2 ), array( 'VEG', 'MIXED' ) ) );
	}

	public function test_another_slot_is_refused(): void {
		$this->assertStringContainsString( 'same plate slot', MealSwap::refusal( self::meal( 1 ), self::meal( 2, 'grain' ), array( 'VEG' ) ) );
	}

	public function test_a_meal_not_suitable_for_a_menu_type_is_refused(): void {
		$this->assertStringContainsString( 'Non-vegetarian', MealSwap::refusal( self::meal( 1 ), self::meal( 2, 'gravy', array( 'VEG' ) ), array( 'VEG', 'NONVEG' ) ) );
	}

	public function test_an_unavailable_or_identical_replacement_is_refused(): void {
		$this->assertNotSame( '', MealSwap::refusal( self::meal( 1 ), self::meal( 2, 'gravy', array( 'VEG' ), true ), array( 'VEG' ) ) );
		$this->assertNotSame( '', MealSwap::refusal( self::meal( 1 ), self::meal( 1 ), array( 'VEG' ) ) );
	}

	public function test_candidates_warn_for_published_and_locked_dates(): void {
		$uses = array(
			array( 'menu_id' => 3, 'menu_date' => '2026-12-09', 'meal_type' => 'VEG', 'status' => 'draft' ),
			array( 'menu_id' => 1, 'menu_date' => '2026-12-07', 'meal_type' => 'VEG', 'status' => 'published' ),
			array( 'menu_id' => 2, 'menu_date' => '2026-12-08', 'meal_type' => 'MIXED', 'status' => 'published' ),
			array( 'menu_id' => 9, 'menu_date' => '2026-12-05', 'meal_type' => 'VEG', 'status' => 'published' ),
		);
		// Monday 7 Dec, 10:00: today is locked, Tuesday is open.
		$list = MealSwap::candidates( $uses, '2026-12-07', '2026-12-08' );

		$this->assertSame( array( 1, 2, 3 ), array_column( $list, 'menu_id' ), 'Past menus left out, sorted by date' );
		$this->assertTrue( $list[0]['locked'] );
		$this->assertTrue( $list[0]['published'] );
		$this->assertFalse( $list[0]['ticked'], 'A locked date is not ticked by default' );
		$this->assertTrue( $list[1]['published'] );
		$this->assertFalse( $list[1]['locked'] );
		$this->assertTrue( $list[1]['ticked'] );
		$this->assertFalse( $list[2]['published'] );
	}

	public function test_a_menu_that_already_has_the_replacement_is_skipped(): void {
		$uses = array( array( 'menu_id' => 1, 'menu_date' => '2026-12-09', 'meal_type' => 'VEG', 'status' => 'draft', 'has_replacement' => true ) );
		$list = MealSwap::candidates( $uses, '2026-12-07', '2026-12-08' );

		$this->assertFalse( $list[0]['ticked'] );
		$this->assertNotSame( '', $list[0]['skip'] );
	}
}
