<?php
/**
 * DeliveryAreaService: the delivery areas (pincode → area name and charge
 * per day), used by the pincode checker, sign-up, the profile, checkout and
 * the delivery charge.
 *
 * The wp-admin screen (Admin\DeliveryAreasPage) only calls this service, so
 * the screen can move into the /manage portal later without changing logic.
 *
 * Owner decisions (21 Dec 2026):
 *  - Checkout delivers only to active pincodes in the table. Empty table =
 *    nothing served at checkout.
 *  - Sign-up and the profile address accept any pincode while the table is
 *    empty; once it has rows they check it. The public checker is hidden
 *    while there are no active areas.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Clock;
use Pazhamei\Domain\DeliveryAreas;
use Pazhamei\Domain\Pincodes;
use Pazhamei\Repositories\DeliveryAreaRepository;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delivery areas.
 */
final class DeliveryAreaService {

	/**
	 * Active areas for this request: pincode => [area, charge_per_day].
	 *
	 * @var array<string, array{area: string, charge_per_day: int}>|null
	 */
	private static ?array $served = null;

	/**
	 * Active areas, pincode => area name and charge per day.
	 *
	 * @return array<string, array{area: string, charge_per_day: int}>
	 */
	public static function served(): array {
		if ( null === self::$served ) {
			self::$served = array();
			foreach ( ( new DeliveryAreaRepository() )->active() as $row ) {
				self::$served[ $row['pincode'] ] = array(
					'area'           => $row['area'],
					'charge_per_day' => $row['charge_per_day'],
				);
			}
		}
		return self::$served;
	}

	/**
	 * Active pincodes (empty = none served).
	 *
	 * @return string[]
	 */
	public static function served_pincodes(): array {
		return array_map( 'strval', array_keys( self::served() ) );
	}

	/**
	 * The active area for a pincode, or null if we don't deliver there.
	 *
	 * @param string $pincode As typed.
	 * @return array{pincode: string, area: string, charge_per_day: int}|null
	 */
	public static function lookup( string $pincode ): ?array {
		$pincode = trim( $pincode );
		$area    = self::served()[ $pincode ] ?? null;
		return null === $area ? null : array( 'pincode' => $pincode ) + $area;
	}

	/**
	 * Every area, active or not (for the admin screen and the export).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all(): array {
		return ( new DeliveryAreaRepository() )->all();
	}

	/**
	 * Add or change one area.
	 *
	 * @param array<string, mixed> $input pincode, area, charge_per_day, active.
	 * @return array{result: string, errors: string[]} result is added, updated or '' on errors.
	 */
	public static function save( array $input ): array {
		$checked = DeliveryAreas::check( $input );
		if ( $checked['errors'] ) {
			return array(
				'result' => '',
				'errors' => $checked['errors'],
			);
		}
		$result       = ( new DeliveryAreaRepository() )->save( $checked['values'], self::now() );
		self::$served = null;
		return array(
			'result' => $result,
			'errors' => array(),
		);
	}

	/**
	 * Turn a pincode on or off (areas are never deleted: old orders name them).
	 *
	 * @param string $pincode 6 digits.
	 * @param bool   $active  On or off.
	 */
	public static function set_active( string $pincode, bool $active ): void {
		( new DeliveryAreaRepository() )->set_active( $pincode, $active, self::now() );
		self::$served = null;
	}

	/**
	 * Import a CSV file: each valid line adds or updates its pincode. Lines with
	 * mistakes are skipped and reported; the rest are saved.
	 *
	 * @param string $text File contents.
	 * @return array{added: int, updated: int, errors: string[]}
	 */
	public static function import_csv( string $text ): array {
		$parsed = DeliveryAreas::parse_csv( $text );
		$report = array(
			'added'   => 0,
			'updated' => 0,
			'errors'  => $parsed['errors'],
		);
		$repo   = new DeliveryAreaRepository();
		foreach ( $parsed['rows'] as $row ) {
			++$report[ $repo->save( $row, self::now() ) ];
		}
		self::$served = null;
		return $report;
	}

	/**
	 * Every area as CSV text (same columns as the import).
	 */
	public static function export_csv(): string {
		$out = implode( ',', DeliveryAreas::CSV_COLUMNS ) . "\n";
		foreach ( self::all() as $row ) {
			$area = '"' . str_replace( '"', '""', $row['area'] ) . '"';
			$out .= $row['pincode'] . ',' . $area . ',' . $row['charge_per_day'] . ',' . ( $row['active'] ? 'yes' : 'no' ) . "\n";
		}
		return $out;
	}

	/**
	 * One-time move of the old "Served pincodes" setting into the table
	 * (0.9.0): each pincode becomes an active area with charge 0 and its
	 * pincode as the area name, to be renamed by the owner. The setting is
	 * then emptied, so running this again does nothing.
	 *
	 * @return int Pincodes moved.
	 */
	public static function migrate_setting(): int {
		$old = Pincodes::clean( (array) Settings::get( 'delivery_pincodes' ) );
		if ( ! $old ) {
			return 0;
		}
		$repo  = new DeliveryAreaRepository();
		$moved = 0;
		foreach ( $old as $pincode ) {
			if ( null === $repo->find_by_pincode( $pincode ) ) {
				$repo->save(
					array(
						'pincode'        => $pincode,
						'area'           => $pincode,
						'charge_per_day' => 0,
						'active'         => 1,
					),
					self::now()
				);
				++$moved;
			}
		}
		Settings::set( 'delivery_pincodes', array() );
		self::$served = null;
		return $moved;
	}

	/**
	 * Forget the cached list (tests and long CLI runs).
	 */
	public static function flush(): void {
		self::$served = null;
	}

	/**
	 * Current IST time for created_at / updated_at.
	 */
	private static function now(): string {
		return Clock::now()->format( 'Y-m-d H:i:s' );
	}
}
