<?php
/**
 * DeliveryAreas: the rules for the "Delivery areas" table (pincode, area
 * name, delivery charge per day, active) and for the delivery charge.
 *
 * Plain PHP, no database: checking one row, reading a CSV file and working
 * out the charge. Services\DeliveryAreaService does the saving.
 *
 * Delivery is charged once per day per order, however many lunches arrive
 * together: charge per day × plan days (Trial 1, 6-day 6, 26-day 26).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delivery area rules.
 */
final class DeliveryAreas {

	/** Highest charge per day the screen accepts (₹), a guard against typing mistakes. */
	public const MAX_CHARGE = 1000;

	/** CSV columns, in order (export and import). */
	public const CSV_COLUMNS = array( 'pincode', 'area', 'charge_per_day', 'active' );

	/**
	 * The delivery charge for one order.
	 *
	 * @param int $per_day   Charge per day (₹).
	 * @param int $plan_days Plan length in days (1, 6 or 26).
	 */
	public static function charge( int $per_day, int $plan_days ): int {
		return max( 0, $per_day ) * max( 0, $plan_days );
	}

	/**
	 * Check one row from the screen or a CSV line.
	 *
	 * @param array<string, mixed> $input pincode, area, charge_per_day, active.
	 * @return array{values: array{pincode: string, area: string, charge_per_day: int, active: int}, errors: string[]}
	 */
	public static function check( array $input ): array {
		$errors  = array();
		$pincode = trim( (string) ( $input['pincode'] ?? '' ) );
		$area    = trim( preg_replace( '/\s+/', ' ', (string) ( $input['area'] ?? '' ) ) );
		$charge  = trim( str_replace( array( '₹', ',', ' ' ), '', (string) ( $input['charge_per_day'] ?? '' ) ) );
		$active  = self::truthy( $input['active'] ?? '1' );

		if ( ! Registration::is_pincode( $pincode ) ) {
			$errors[] = 'Pincode must be 6 digits, e.g. 600116.';
		}
		if ( '' === $area ) {
			$errors[] = 'Please enter the area name, e.g. Porur.';
		} elseif ( function_exists( 'mb_strlen' ) ? mb_strlen( $area ) > 100 : strlen( $area ) > 100 ) {
			$errors[] = 'The area name can be at most 100 characters.';
		}
		if ( '' === $charge ) {
			$charge = '0';
		}
		if ( ! preg_match( '/^\d+$/', $charge ) ) {
			$errors[] = 'Delivery charge per day must be a whole number of rupees (0 or more).';
		} elseif ( (int) $charge > self::MAX_CHARGE ) {
			$errors[] = 'Delivery charge per day can be at most ₹' . self::MAX_CHARGE . '.';
		}

		return array(
			'values' => array(
				'pincode'        => $pincode,
				'area'           => $area,
				'charge_per_day' => (int) $charge,
				'active'         => $active ? 1 : 0,
			),
			'errors' => $errors,
		);
	}

	/**
	 * Read a CSV file: a header line with the CSV_COLUMNS (any order; `active`
	 * optional), then one area per line.
	 *
	 * @param string $text File contents.
	 * @return array{rows: array<int, array{pincode: string, area: string, charge_per_day: int, active: int}>, errors: string[]}
	 */
	public static function parse_csv( string $text ): array {
		$text  = preg_replace( '/^\xEF\xBB\xBF/', '', $text ); // Excel's byte-order mark.
		$lines = preg_split( '/\r\n|\r|\n/', trim( (string) $text ) );
		$rows  = array();
		$seen  = array();
		$errs  = array();

		$header = array_map( static fn( $h ) => strtolower( trim( (string) $h ) ), str_getcsv( (string) array_shift( $lines ), ',', '"', '' ) );
		foreach ( array( 'pincode', 'area', 'charge_per_day' ) as $needed ) {
			if ( ! in_array( $needed, $header, true ) ) {
				return array(
					'rows'   => array(),
					'errors' => array( 'The first line must name the columns: pincode,area,charge_per_day,active.' ),
				);
			}
		}

		foreach ( $lines as $i => $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$cells = str_getcsv( $line, ',', '"', '' );
			$input = array();
			foreach ( $header as $col => $name ) {
				$input[ $name ] = $cells[ $col ] ?? '';
			}
			if ( ! in_array( 'active', $header, true ) ) {
				$input['active'] = '1';
			}
			$checked = self::check( $input );
			$number  = $i + 2; // Line number in the file (the header is line 1).
			if ( $checked['errors'] ) {
				$errs[] = 'Line ' . $number . ': ' . implode( ' ', $checked['errors'] );
				continue;
			}
			if ( isset( $seen[ $checked['values']['pincode'] ] ) ) {
				$errs[] = 'Line ' . $number . ': pincode ' . $checked['values']['pincode'] . ' appears twice.';
				continue;
			}
			$seen[ $checked['values']['pincode'] ] = true;
			$rows[]                                = $checked['values'];
		}

		return array(
			'rows'   => $rows,
			'errors' => $errs,
		);
	}

	/**
	 * Yes / no from a form or CSV cell ("1", "yes", "active", "true").
	 *
	 * @param mixed $value Cell.
	 */
	public static function truthy( $value ): bool {
		return in_array( strtolower( trim( (string) $value ) ), array( '1', 'yes', 'y', 'true', 'active', 'on' ), true );
	}
}
