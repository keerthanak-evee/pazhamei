<?php
/**
 * Tests for the profile email opt-ins: defaults, saving and being respected.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\ProfileInput;
use Pazhamei\Domain\Reminders;
use Pazhamei\Tests\Fakes\MemoryDb;
use Pazhamei\Tests\Fakes\MemoryProfiles;
use PHPUnit\Framework\TestCase;

/**
 * "Remind me at 6 PM" (off by default) and "Remind me when my plan is about to end" (on by default).
 */
final class RemindersTest extends TestCase {

	/**
	 * @return array<string, mixed>
	 */
	private static function form(): array {
		return array(
			'name'         => 'Meena Raghavan',
			'mobile'       => '9123456780',
			'address_1'    => 'Flat 4B',
			'address_2'    => '',
			'city'         => 'Chennai',
			'pincode'      => '600042',
			'dietary'      => 'VEG',
			'allergens'    => array(),
			'instructions' => '',
		);
	}

	public function test_defaults_without_a_profile_row(): void {
		$this->assertFalse( Reminders::wants_evening( null ), 'The 6 PM reminder is off by default' );
		$this->assertTrue( Reminders::wants_renewal( null ), 'The renewal reminder is on by default' );
	}

	public function test_defaults_for_a_profile_row_from_the_database(): void {
		$row = array( 'remind_tomorrow' => '0', 'remind_renewal' => '1' );
		$this->assertFalse( Reminders::wants_evening( $row ) );
		$this->assertTrue( Reminders::wants_renewal( $row ) );
		$this->assertTrue( Reminders::wants_renewal( array( 'mobile' => '9' ) ), 'A row without the column counts as the default' );
	}

	public function test_the_form_values_are_read_as_booleans(): void {
		$on  = ProfileInput::check( self::form() + array( 'remind_tomorrow' => true, 'remind_renewal' => false ), array(), array(), static fn() => false );
		$off = ProfileInput::check( self::form() + array( 'remind_tomorrow' => 'false', 'remind_renewal' => '1' ), array(), array(), static fn() => false );

		$this->assertTrue( $on['values']['remind_tomorrow'] );
		$this->assertFalse( $on['values']['remind_renewal'] );
		$this->assertFalse( $off['values']['remind_tomorrow'] );
		$this->assertTrue( $off['values']['remind_renewal'] );
	}

	public function test_a_client_that_does_not_send_them_changes_nothing(): void {
		$result = ProfileInput::check( self::form(), array(), array(), static fn() => false );

		$this->assertArrayNotHasKey( 'remind_tomorrow', $result['values'] );
		$this->assertArrayNotHasKey( 'remind_renewal', $result['values'] );
	}

	public function test_saved_choices_are_what_the_reminders_respect(): void {
		$profiles = new MemoryProfiles( new MemoryDb() );
		$profiles->ensure( 7, '2026-11-27 10:00:00' );
		$profiles->update( 7, array( 'remind_tomorrow' => 1, 'remind_renewal' => 0 ) );

		$row = $profiles->get( 7 );
		$this->assertTrue( Reminders::wants_evening( $row ) );
		$this->assertFalse( Reminders::wants_renewal( $row ) );
	}
}
