<?php
/**
 * Tests for the admin portal's operating settings (/manage step 4) and who may
 * use the Enquiries, Support and Settings screens.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\EnquiryStatus;
use Pazhamei\Domain\OperationsInput;
use Pazhamei\Install\Roles;
use PHPUnit\Framework\TestCase;

/**
 * Operations settings and capabilities.
 */
final class ManageContentTest extends TestCase {

	private function good(): array {
		return array( 'cutoff_time' => '20:00', 'auto_mark_delivered' => '1', 'store_open' => false, 'renewal_reminder_meals' => '2', 'paused_first_days' => '14', 'paused_repeat_days' => '30' );
	}

	public function test_good_operations_are_accepted(): void {
		$r = OperationsInput::check( $this->good() );
		$this->assertSame( array(), $r['errors'] );
		$this->assertSame( '20:00', $r['values']['cutoff_time'] );
		$this->assertTrue( $r['values']['auto_mark_delivered'] );
		$this->assertFalse( $r['values']['store_open'] );
		$this->assertSame( 14, $r['values']['paused_first_days'] );
	}

	public function test_bad_cutoff_times_are_refused(): void {
		foreach ( array( '8pm', '24:00', '20:60', '', '2000' ) as $time ) {
			$this->assertArrayHasKey( 'cutoff_time', OperationsInput::check( array( 'cutoff_time' => $time ) + $this->good() )['errors'], $time );
		}
		$this->assertSame( array(), OperationsInput::check( array( 'cutoff_time' => '19:30' ) + $this->good() )['errors'] );
	}

	public function test_reminder_numbers_are_checked(): void {
		$bad = array(
			'renewal_reminder_meals' => array( '0', '11', 'x' ),
			'paused_first_days'      => array( '0', '366' ),
			'paused_repeat_days'     => array( '0', '366', '' ),
		);
		foreach ( $bad as $field => $values ) {
			foreach ( $values as $value ) {
				$this->assertArrayHasKey( $field, OperationsInput::check( array( $field => $value ) + $this->good() )['errors'], $field . '=' . $value );
			}
		}
	}

	public function test_store_open_is_a_switch_that_is_off_unless_ticked(): void {
		$this->assertFalse( OperationsInput::check( array( 'store_open' => '' ) + $this->good() )['values']['store_open'] );
		$this->assertTrue( OperationsInput::check( array( 'store_open' => true ) + $this->good() )['values']['store_open'] );
	}

	public function test_enquiry_statuses(): void {
		foreach ( array( 'new', 'contacted', 'converted', 'closed' ) as $status ) {
			$this->assertTrue( EnquiryStatus::is_valid( $status ) );
		}
		$this->assertFalse( EnquiryStatus::is_valid( 'deleted' ) );
	}

	public function test_screens_are_for_admin_capabilities_only(): void {
		foreach ( array( 'pz_manage_customers', 'pz_manage_settings' ) as $cap ) {
			$this->assertContains( $cap, Roles::all_caps() );
			$this->assertNotContains( $cap, Roles::KITCHEN_CAPS );
			$this->assertNotContains( $cap, Roles::CUSTOMER_CAPS );
		}
	}
}
