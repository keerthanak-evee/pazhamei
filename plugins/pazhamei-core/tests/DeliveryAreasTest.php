<?php
/**
 * Delivery areas and the delivery charge (21 Dec 2026): charged once per day
 * per order, however many lunches arrive together.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\DeliveryAreas;
use PHPUnit\Framework\TestCase;

/**
 * Delivery area rules.
 */
final class DeliveryAreasTest extends TestCase {

	public function test_delivery_is_charged_once_per_day_whatever_the_lunches(): void {
		// The owner's examples at ₹20 a day. The number of lunches is not an input at all.
		$this->assertSame( 120, DeliveryAreas::charge( 20, 6 ), '6-day with 1 lunch, or with Veg 2 + Non-Veg 1' );
		$this->assertSame( 520, DeliveryAreas::charge( 20, 26 ), '26-day with 2 lunches' );
		$this->assertSame( 20, DeliveryAreas::charge( 20, 1 ), 'Trial' );
		$this->assertSame( 0, DeliveryAreas::charge( 0, 26 ), 'Free delivery area' );
	}

	public function test_a_valid_area(): void {
		$checked = DeliveryAreas::check(
			array(
				'pincode'        => ' 600116 ',
				'area'           => '  Porur  ',
				'charge_per_day' => '₹20',
				'active'         => 'yes',
			)
		);
		$this->assertSame( array(), $checked['errors'] );
		$this->assertSame(
			array(
				'pincode'        => '600116',
				'area'           => 'Porur',
				'charge_per_day' => 20,
				'active'         => 1,
			),
			$checked['values']
		);
	}

	public function test_mistakes_are_refused(): void {
		$this->assertCount( 1, DeliveryAreas::check( array( 'pincode' => '6001', 'area' => 'X', 'charge_per_day' => '0' ) )['errors'] );
		$this->assertCount( 1, DeliveryAreas::check( array( 'pincode' => '600116', 'area' => '', 'charge_per_day' => '0' ) )['errors'] );
		$this->assertCount( 1, DeliveryAreas::check( array( 'pincode' => '600116', 'area' => 'Porur', 'charge_per_day' => '-5' ) )['errors'] );
		$this->assertCount( 1, DeliveryAreas::check( array( 'pincode' => '600116', 'area' => 'Porur', 'charge_per_day' => '12.5' ) )['errors'] );
		$this->assertCount( 1, DeliveryAreas::check( array( 'pincode' => '600116', 'area' => 'Porur', 'charge_per_day' => '5000' ) )['errors'] );
		$this->assertSame( 0, DeliveryAreas::check( array( 'pincode' => '600116', 'area' => 'Porur', 'charge_per_day' => '' ) )['values']['charge_per_day'], 'Empty charge = free' );
		$this->assertSame( 0, DeliveryAreas::check( array( 'pincode' => '600116', 'area' => 'Porur', 'active' => 'no' ) )['values']['active'] );
	}

	public function test_csv_import(): void {
		$csv    = "\xEF\xBB\xBFpincode,area,charge_per_day,active\r\n"
			. "600999,\"TEST Porur, west\",20,yes\r\n"
			. "600998,TEST Guindy,25,no\r\n"
			. "\r\n"
			. "12345,Bad,10,yes\r\n"
			. "600999,TEST again,30,yes\r\n";
		$parsed = DeliveryAreas::parse_csv( $csv );

		$this->assertCount( 2, $parsed['rows'] );
		$this->assertSame( 'TEST Porur, west', $parsed['rows'][0]['area'] );
		$this->assertSame( 0, $parsed['rows'][1]['active'] );
		$this->assertCount( 2, $parsed['errors'] );
		$this->assertStringStartsWith( 'Line 5:', $parsed['errors'][0] );
		$this->assertStringContainsString( 'appears twice', $parsed['errors'][1] );
	}

	public function test_csv_without_active_column_and_without_header(): void {
		$parsed = DeliveryAreas::parse_csv( "area,pincode,charge_per_day\nTEST Kundrathur,600997,15\n" );
		$this->assertSame( 1, $parsed['rows'][0]['active'], 'Columns in any order; active defaults to yes' );
		$this->assertSame( '600997', $parsed['rows'][0]['pincode'] );

		$this->assertCount( 1, DeliveryAreas::parse_csv( "600997,TEST,15\n" )['errors'], 'A file without the header line is refused' );
	}
}
