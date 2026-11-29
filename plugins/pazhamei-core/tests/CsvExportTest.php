<?php
/**
 * Tests for the CSV exports: columns, BOM, and spreadsheet-formula safety.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Export\CsvWriter;
use Pazhamei\Export\Datasets;
use PHPUnit\Framework\TestCase;

/**
 * Exports are safe to open in Excel.
 */
final class CsvExportTest extends TestCase {

	/**
	 * Rows of a built file, without the BOM.
	 *
	 * @param string $csv File contents.
	 * @return array<int, array<int, string|null>>
	 */
	private function lines( string $csv ): array {
		return array_map( 'str_getcsv', explode( "\n", trim( substr( $csv, 3 ) ) ) );
	}

	public function test_the_file_starts_with_a_utf8_bom_so_rupees_show_in_excel(): void {
		$csv = CsvWriter::build( array( array( 'a', 'Amount ₹', CsvWriter::TEXT ) ), array( array( 'a' => 'x' ) ) );
		$this->assertSame( "\xEF\xBB\xBF", substr( $csv, 0, 3 ) );
		$this->assertStringContainsString( 'Amount ₹', $csv );
	}

	public function test_text_cells_that_start_like_a_formula_get_an_apostrophe(): void {
		foreach ( array( '=1+1', '+919840972110', '-2+3', '@SUM(A1)', "\tTab", "\rReturn" ) as $text ) {
			$this->assertSame( "'" . $text, CsvWriter::cell( $text, CsvWriter::TEXT ), json_encode( $text ) );
		}
		$this->assertSame( 'Anjali', CsvWriter::cell( 'Anjali', CsvWriter::TEXT ) );
		$this->assertSame( '', CsvWriter::cell( '', CsvWriter::TEXT ) );
		$this->assertSame( '2026-12-01', CsvWriter::cell( '2026-12-01', CsvWriter::TEXT ) );
	}

	public function test_number_columns_are_left_alone(): void {
		$this->assertSame( '1080', CsvWriter::cell( 1080, CsvWriter::NUMBER ) );
		$this->assertSame( '-5', CsvWriter::cell( -5, CsvWriter::NUMBER ), 'A negative count is still a number' );
		$this->assertSame( '12.50', CsvWriter::cell( '12.50', CsvWriter::NUMBER ) );
	}

	public function test_a_number_column_holding_text_is_neutralised_too(): void {
		$this->assertSame( "'=cmd|calc", CsvWriter::cell( '=cmd|calc', CsvWriter::NUMBER ) );
	}

	public function test_daily_orders_have_the_right_columns_and_neutralise_only_text(): void {
		$orders = array(
			array(
				'id'             => 12,
				'service_date'   => '2026-12-01',
				'customer_id'    => 7,
				'meal_type'      => 'NONVEG',
				'quantity'       => 1,
				'status'         => 'confirmed',
				'address_json'   => json_encode( array( 'line1' => '=HYPERLINK(evil)', 'city' => 'Chennai', 'postcode' => '600032' ) ),
				'allergens_json' => json_encode( array( array( 'name' => 'Peanut', 'severity' => 'severe' ) ) ),
				'instructions'   => '@call me',
			),
		);
		$rows = Datasets::daily_orders( $orders, array( 7 => array( 'name' => 'Anjali S', 'mobile' => '+919876543210' ) ) );
		$csv  = $this->lines( CsvWriter::build( Datasets::daily_order_columns(), $rows ) );

		$this->assertSame( array( 'Date', 'Order ID', 'Customer ID', 'Customer', 'Mobile', 'Meal type', 'Quantity', 'Status', 'Delivery address', 'Pincode', 'Allergens', 'Instructions' ), $csv[0] );
		$row = array_combine( $csv[0], $csv[1] );
		$this->assertSame( '12', $row['Order ID'], 'IDs untouched' );
		$this->assertSame( '1', $row['Quantity'] );
		$this->assertSame( 'Non-vegetarian', $row['Meal type'] );
		$this->assertSame( "'=HYPERLINK(evil), Chennai", $row['Delivery address'] );
		$this->assertSame( "'+919876543210", $row['Mobile'] );
		$this->assertSame( "'@call me", $row['Instructions'] );
		$this->assertSame( 'Peanut (severe)', $row['Allergens'] );
		$this->assertSame( '600032', $row['Pincode'] );
	}

	public function test_cancelled_orders_are_not_in_the_kitchens_file(): void {
		$orders = array(
			array( 'id' => 1, 'service_date' => '2026-12-01', 'customer_id' => 7, 'meal_type' => 'VEG', 'quantity' => 1, 'status' => 'confirmed', 'address_json' => '{}', 'allergens_json' => '[]', 'instructions' => '' ),
			array( 'id' => 2, 'service_date' => '2026-12-01', 'customer_id' => 8, 'meal_type' => 'VEG', 'quantity' => 1, 'status' => 'cancelled', 'address_json' => '{}', 'allergens_json' => '[]', 'instructions' => '' ),
		);
		$rows = Datasets::daily_orders( $orders, array() );

		$this->assertSame( array( 1 ), array_column( $rows, 'order_id' ), 'A holiday- or admin-cancelled order must not reach the kitchen' );
	}

	public function test_customer_and_enquiry_exports_have_their_columns(): void {
		$this->assertSame( array( 'Customer ID', 'Name', 'Email', 'Mobile', 'Address', 'Pincode', 'Registered', 'Packs bought', 'Current plan', 'Current status', 'Current pack ends' ), array_column( Datasets::customer_columns(), 1 ) );
		$this->assertSame( array( 'ID', 'Received', 'Name', 'Mobile', 'Email', 'Area', 'Pincode', 'Plan', 'Meal type', 'Preferred start', 'Message', 'Status', 'Notes' ), array_column( Datasets::enquiry_columns(), 1 ) );
	}
}
