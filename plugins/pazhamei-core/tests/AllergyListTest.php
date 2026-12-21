<?php
/**
 * Tests for the kitchen allergy list (Domain\AllergyList through
 * Services\KitchenService): only customers with allergies or instructions,
 * with severity, sorted by meal type then name, frozen at the lock.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\Actor;
use Pazhamei\Domain\AllergyList;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * Allergy list.
 */
final class AllergyListTest extends TestCase {

	/**
	 * Three customers from Monday 30 Nov: 1 Mixed with a severe peanut
	 * allergy, 2 Veg with nothing, 3 Veg with only instructions.
	 */
	private function kit(): TestKit {
		$kit = new TestKit( '2026-11-27 10:00:00' );
		$kit->buy( 1, 'D6', 'MIXED' );
		$kit->buy( 2, 'D6', 'VEG' );
		$kit->buy( 3, 'D6', 'VEG' );
		$kit->stores->profiles->allergen_data[1] = array(
			array( 'name' => 'Sesame', 'severity' => 'mild' ),
			array( 'name' => 'Peanuts', 'severity' => 'severe' ),
		);
		$kit->stores->profiles->ensure( 3, '2026-11-27 10:00:00' );
		$kit->stores->profiles->update( 3, array( 'instructions' => 'Less spice, no onion' ) );
		return $kit;
	}

	public function test_only_customers_with_allergies_or_instructions_are_listed(): void {
		$list = $this->kit()->engine->kitchen()->allergies( '2026-11-30' );

		$this->assertSame( array( 3, 1 ), array_column( $list, 'customer_id' ), 'Veg before Mixed; customer 2 has nothing to show' );
	}

	public function test_severity_is_shown_most_serious_first_and_severe_is_flagged(): void {
		$list = $this->kit()->engine->kitchen()->allergies( '2026-11-30' );
		$one  = $list[1];

		$this->assertTrue( $one['severe'] );
		$this->assertSame( array( 'Peanuts', 'Sesame' ), array_column( $one['allergens'], 'name' ) );
		$this->assertSame( array( 'severe', 'mild' ), array_column( $one['allergens'], 'severity' ) );
		$this->assertSame( 'Mixed', $one['meal_type_label'] );
		$this->assertSame( 'Test Customer 1', $one['name'] );
		$this->assertSame( '600001', $one['area'] );

		$this->assertFalse( $list[0]['severe'] );
		$this->assertSame( 'Less spice, no onion', $list[0]['instructions'] );
	}

	public function test_after_the_lock_the_list_is_the_frozen_snapshot(): void {
		$kit = $this->kit()->at( '2026-11-29 20:01:00' );
		$kit->engine->lock_job()->run( Actor::system() );

		// The customer edits their profile after the lock: Monday's order keeps what was locked.
		$kit->stores->profiles->allergen_data[1] = array();
		$list = $kit->engine->kitchen()->allergies( '2026-11-30' );

		$this->assertSame( array( 3, 1 ), array_column( $list, 'customer_id' ) );
		$this->assertTrue( $list[1]['severe'] );

		// Tuesday is not locked yet: it follows the current profile.
		$this->assertSame( array( 3 ), array_column( $kit->engine->kitchen()->allergies( '2026-12-01' ), 'customer_id' ) );
	}

	public function test_names_sort_within_a_meal_type_ignoring_case(): void {
		$list = AllergyList::build(
			array(
				array( 'customer_id' => 1, 'name' => 'ravi', 'meal_type' => 'VEG', 'allergens' => array(), 'instructions' => 'x' ),
				array( 'customer_id' => 2, 'name' => 'Anitha', 'meal_type' => 'VEG', 'allergens' => array(), 'instructions' => 'x' ),
				array( 'customer_id' => 3, 'name' => 'Bala', 'meal_type' => 'NONVEG', 'allergens' => array(), 'instructions' => 'x' ),
				array( 'customer_id' => 4, 'name' => 'Zed', 'meal_type' => 'VEG', 'allergens' => array(), 'instructions' => '   ' ),
			)
		);
		$this->assertSame( array( 'Anitha', 'ravi', 'Bala' ), array_column( $list, 'name' ), 'Blank instructions alone do not list a customer' );
	}

	public function test_one_row_per_customer_with_all_their_lunches(): void {
		$list = AllergyList::build(
			array(
				array( "customer_id" => 7, "name" => "Anitha", "area" => "", "meal_type" => "NONVEG", "quantity" => 1, "allergens" => array( array( "name" => "Peanuts", "severity" => "severe" ) ), "instructions" => "" ),
				array( "customer_id" => 7, "name" => "Anitha", "area" => "", "meal_type" => "VEG", "quantity" => 2, "allergens" => array( array( "name" => "Peanuts", "severity" => "severe" ) ), "instructions" => "" ),
			)
		);
		$this->assertCount( 1, $list );
		$this->assertSame( "2 × Veg, 1 × Non-Veg", $list[0]["meal_type_label"] );
		$this->assertSame( "VEG", $list[0]["meal_type"] );
	}
}
