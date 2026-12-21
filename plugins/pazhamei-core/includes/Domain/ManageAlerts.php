<?php
/**
 * ManageAlerts: turns the numbers on the admin Dashboard into the alert list.
 *
 * The Dashboard gathers a few facts (how many lunches were not delivered, how
 * many are still pending after 18:00, which jobs failed, ...). This class
 * decides which of them deserve an alert, in what order, and what each says.
 * It is plain PHP so it can be tested without WordPress.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The alert rules of the admin Dashboard.
 */
final class ManageAlerts {

	/**
	 * The alerts for these facts, most serious first. Nothing wrong gives an empty list.
	 *
	 * @param array{failed?: int, pending_late?: int, unconfirmed?: int, jobs_failed?: string[], emails_failed?: int} $facts Facts gathered by Services\ManageDashboard.
	 * @return array<int, array{key: string, level: string, text: string, path: string}>
	 */
	public static function build( array $facts ): array {
		$alerts = array();

		$jobs = array_values( (array) ( $facts['jobs_failed'] ?? array() ) );
		if ( $jobs ) {
			$alerts[] = self::alert( 'jobs', 'bad', 'Job failed or has not run: ' . implode( ', ', $jobs ), '/manage/settings/' );
		}

		$failed = (int) ( $facts['failed'] ?? 0 );
		if ( $failed > 0 ) {
			$alerts[] = self::alert( 'failed', 'bad', self::count( $failed, 'customer', 'customers' ) . ' not delivered today', '/manage/deliveries/' );
		}

		$pending = (int) ( $facts['pending_late'] ?? 0 );
		if ( $pending > 0 ) {
			$alerts[] = self::alert( 'pending', 'warn', self::count( $pending, 'customer', 'customers' ) . ' still pending after 6 pm', '/manage/deliveries/' );
		}

		$unconfirmed = (int) ( $facts['unconfirmed'] ?? 0 );
		if ( $unconfirmed > 0 ) {
			$alerts[] = self::alert( 'unconfirmed', 'warn', self::count( $unconfirmed, 'customer', 'customers' ) . ' not confirmed by the kitchen last night', '/manage/deliveries/' );
		}

		$emails = (int) ( $facts['emails_failed'] ?? 0 );
		if ( $emails > 0 ) {
			$alerts[] = self::alert( 'emails', 'warn', self::count( $emails, 'email', 'emails' ) . ' failed to send in the last 24 hours', '/manage/emails/' );
		}

		return $alerts;
	}

	/**
	 * "1 customer" or "3 customers".
	 *
	 * @param int    $n        Number.
	 * @param string $one      Singular.
	 * @param string $many     Plural.
	 */
	public static function count( int $n, string $one, string $many ): string {
		return $n . ' ' . ( 1 === $n ? $one : $many );
	}

	/**
	 * One alert row.
	 *
	 * @param string $key   Short name.
	 * @param string $level 'bad' (needs action now) or 'warn' (look at it).
	 * @param string $text  What to show.
	 * @param string $path  Where to look, as a site path.
	 * @return array{key: string, level: string, text: string, path: string}
	 */
	private static function alert( string $key, string $level, string $text, string $path ): array {
		return compact( 'key', 'level', 'text', 'path' );
	}
}
