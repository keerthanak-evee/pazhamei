<?php
/**
 * Tests for the admin portal's Menus rules (/manage step 3): the dish form, the
 * menu settings, and who may change menus.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\MealInput;
use Pazhamei\Domain\MenuSettingsInput;
use Pazhamei\Install\Roles;
use PHPUnit\Framework\TestCase;

/**
 * Dish input, menu settings and menu capabilities.
 */
final class ManageMenusTest extends TestCase {

	private const ALLERGENS = array( 1, 2, 3 );

	public function test_a_good_dish_is_cleaned(): void {
		$r = MealInput::check(
			array(
				'name'        => '  <b>Lemon</b>  Rice ',
				'slot'        => 'grain',
				'meal_types'  => array( 'veg', 'NONVEG', 'HACK' ),
				'kcal'        => '320',
				'protein_g'   => '',
				'contains'    => array( '2', '9', 'x' ),
				'unavailable' => true,
			),
			self::ALLERGENS
		);
		$this->assertSame( array(), $r['errors'] );
		$this->assertSame( 'Lemon Rice', $r['values']['name'] );
		$this->assertSame( array( 'VEG', 'NONVEG' ), $r['values']['meal_types'] );
		$this->assertSame( 320, $r['values']['nutrition']['kcal'] );
		$this->assertNull( $r['values']['nutrition']['protein_g'], 'empty means not shown' );
		$this->assertSame( array( 2 ), $r['values']['contains'], 'only known allergens are kept' );
		$this->assertTrue( $r['values']['unavailable'] );
	}

	public function test_bad_dishes_are_refused(): void {
		$bad = array(
			'name'       => array( 'name' => '', 'slot' => 'grain', 'meal_types' => array( 'VEG' ) ),
			'slot'       => array( 'name' => 'Rice', 'slot' => 'dessert', 'meal_types' => array( 'VEG' ) ),
			'meal_types' => array( 'name' => 'Rice', 'slot' => 'grain', 'meal_types' => array() ),
			'kcal'       => array( 'name' => 'Rice', 'slot' => 'grain', 'meal_types' => array( 'VEG' ), 'kcal' => '-5' ),
			'fat_g'      => array( 'name' => 'Rice', 'slot' => 'grain', 'meal_types' => array( 'VEG' ), 'fat_g' => '9999' ),
		);
		foreach ( $bad as $key => $input ) {
			$this->assertArrayHasKey( $key, MealInput::check( $input, self::ALLERGENS )['errors'], $key );
		}
		$long = MealInput::check( array( 'name' => str_repeat( 'x', 101 ), 'slot' => 'grain', 'meal_types' => array( 'VEG' ) ), self::ALLERGENS );
		$this->assertArrayHasKey( 'name', $long['errors'] );
	}

	public function test_menu_settings(): void {
		$ok = MenuSettingsInput::check( array( 'weeks' => '4', 'anchor' => '2026-12-28', 'serving_sizes' => " Rice 150 g \n" ) );
		$this->assertSame( array(), $ok['errors'] );
		$this->assertSame( 4, $ok['weeks'] );
		$this->assertSame( 'Rice 150 g', $ok['serving_sizes'] );

		foreach ( array( '0', '5', 'x', '' ) as $weeks ) {
			$this->assertArrayHasKey( 'weeks', MenuSettingsInput::check( array( 'weeks' => $weeks, 'anchor' => '2026-12-28' ) )['errors'], 'weeks ' . $weeks );
		}
		$this->assertArrayHasKey( 'anchor', MenuSettingsInput::check( array( 'weeks' => '1', 'anchor' => 'soon' ) )['errors'] );
		$this->assertArrayHasKey( 'serving_sizes', MenuSettingsInput::check( array( 'weeks' => '1', 'anchor' => '2026-12-28', 'serving_sizes' => str_repeat( 'x', 601 ) ) )['errors'] );
	}

	public function test_menu_capability_belongs_to_admins_only(): void {
		$this->assertContains( 'pz_manage_menu', Roles::all_caps() );
		$this->assertNotContains( 'pz_manage_menu', Roles::KITCHEN_CAPS );
		$this->assertNotContains( 'pz_manage_menu', Roles::CUSTOMER_CAPS );
	}
}
