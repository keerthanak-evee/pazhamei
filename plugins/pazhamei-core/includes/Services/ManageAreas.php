<?php
/**
 * ManageAreas: the Delivery areas screen of /manage.
 *
 * Wraps DeliveryAreaService (add or change, turn off or on, CSV import and
 * export) and adds, for each pincode, how many customers live there and how
 * many open packs they hold. Every change is in the change log. The CSV export
 * is rate-limited (5 an hour per admin).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Clock;
use Pazhamei\Domain\Actor;
use Pazhamei\Domain\RuleViolation;
use Pazhamei\Repositories\DeliveryAreaRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delivery areas for the admin portal.
 */
final class ManageAreas {

	/** CSV exports allowed per admin per hour. */
	public const EXPORTS_PER_HOUR = 5;

	/**
	 * Every area with its customer and pack counts.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all(): array {
		$usage = ( new DeliveryAreaRepository() )->usage();
		$rows  = array();
		foreach ( DeliveryAreaService::all() as $area ) {
			$count  = $usage[ $area['pincode'] ] ?? array( 'customers' => 0, 'packs' => 0 );
			$rows[] = $area + $count;
		}
		return $rows;
	}

	/**
	 * Add or change one area.
	 *
	 * @param array<string, mixed> $in    pincode, area, charge_per_day, active (bool).
	 * @param Actor                $actor The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation When a field is wrong.
	 */
	public static function save( array $in, Actor $actor ): string {
		$input  = array(
			'pincode'        => (string) ( $in['pincode'] ?? '' ),
			'area'           => (string) ( $in['area'] ?? '' ),
			'charge_per_day' => (string) ( $in['charge_per_day'] ?? '' ),
			'active'         => ! empty( $in['active'] ) ? '1' : '0',
		);
		$before = self::find( $input['pincode'] );
		$result = DeliveryAreaService::save( $input );
		if ( $result['errors'] ) {
			throw new RuleViolation( 'invalid', implode( ' ', $result['errors'] ) );
		}
		Engine::live()->log( 'area', (int) $input['pincode'], 'area_' . $result['result'], $before, self::find( $input['pincode'] ), $actor, $input['pincode'] );
		return 'Pincode ' . $input['pincode'] . ' ' . $result['result'] . '.';
	}

	/**
	 * Turn an area off or on.
	 *
	 * @param string $pincode 6 digits.
	 * @param bool   $on      On or off.
	 * @param Actor  $actor   The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation When the pincode is not in the list.
	 */
	public static function set_active( string $pincode, bool $on, Actor $actor ): string {
		$before = self::find( $pincode );
		if ( null === $before ) {
			throw new RuleViolation( 'not_found', 'That pincode is not in the list.' );
		}
		DeliveryAreaService::set_active( $pincode, $on );
		Engine::live()->log( 'area', (int) $pincode, $on ? 'area_on' : 'area_off', $before, self::find( $pincode ), $actor, $pincode );
		return 'Pincode ' . $pincode . ' is now ' . ( $on ? 'active.' : 'off (not served).' );
	}

	/**
	 * Import CSV text (adds new pincodes, updates existing ones; bad lines are skipped and listed).
	 *
	 * @param string $text  File contents.
	 * @param Actor  $actor The admin.
	 * @return string Confirmation.
	 * @throws RuleViolation For an empty or too large file.
	 */
	public static function import( string $text, Actor $actor ): string {
		if ( '' === trim( $text ) ) {
			throw new RuleViolation( 'no_file', 'Please choose a CSV file to import.' );
		}
		if ( strlen( $text ) > 512 * 1024 ) {
			throw new RuleViolation( 'too_big', 'That file is too big (at most 512 KB).' );
		}
		$report = DeliveryAreaService::import_csv( $text );
		Engine::live()->log( 'area', 0, 'areas_imported', null, array( 'added' => $report['added'], 'updated' => $report['updated'], 'skipped' => count( $report['errors'] ) ), $actor, 'CSV import' );
		return sprintf( 'Import: %d added, %d updated.', $report['added'], $report['updated'] ) . ( $report['errors'] ? ' Skipped: ' . implode( ' ', array_slice( $report['errors'], 0, 10 ) ) : '' );
	}

	/**
	 * The CSV text, if this admin has not exported too often.
	 *
	 * @param int $user_id The admin.
	 * @throws RuleViolation When over the hourly limit.
	 */
	public static function export( int $user_id ): string {
		$limiter = new RateLimiter( new TransientStore(), self::EXPORTS_PER_HOUR, 3600 );
		if ( ! $limiter->attempt( 'pz_rl_export_' . $user_id, Clock::now()->getTimestamp() ) ) {
			throw new RuleViolation( 'rate_limited', 'You have exported a lot in the last hour. Please try again later.' );
		}
		return DeliveryAreaService::export_csv();
	}

	/**
	 * One area by pincode, or null.
	 *
	 * @param string $pincode 6 digits.
	 * @return array<string, mixed>|null
	 */
	private static function find( string $pincode ): ?array {
		foreach ( DeliveryAreaService::all() as $area ) {
			if ( $area['pincode'] === trim( $pincode ) ) {
				return $area;
			}
		}
		return null;
	}
}
