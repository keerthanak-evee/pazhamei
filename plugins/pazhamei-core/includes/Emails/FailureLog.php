<?php
/**
 * FailureLog: remembers the emails WordPress could not send.
 *
 * WordPress fires `wp_mail_failed` when a send fails. We keep the last 50
 * failures (time, subject, error) in the option `pz_mail_failures`, so the
 * admin Dashboard can warn "N emails failed in the last 24 hours" and the
 * Email log screen can list them. The recipient's address is not stored.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Emails;

use Pazhamei\Clock;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps a short list of failed sends.
 */
final class FailureLog {

	/** Option holding the list. */
	public const OPTION = 'pz_mail_failures';

	/** How many failures are kept. */
	public const KEEP = 50;

	/**
	 * Hook in.
	 */
	public static function register(): void {
		add_action( 'wp_mail_failed', array( self::class, 'record' ) );
	}

	/**
	 * Remember one failure.
	 *
	 * @param WP_Error $error What WordPress reports.
	 */
	public static function record( $error ): void {
		if ( ! $error instanceof WP_Error ) {
			return;
		}
		$data = (array) $error->get_error_data();
		$list = self::all();
		array_unshift(
			$list,
			array(
				'at'      => Clock::now()->format( 'Y-m-d H:i:s' ),
				'subject' => mb_substr( sanitize_text_field( (string) ( $data['subject'] ?? '' ) ), 0, 150 ),
				'error'   => mb_substr( sanitize_text_field( $error->get_error_message() ), 0, 300 ),
			)
		);
		update_option( self::OPTION, array_slice( $list, 0, self::KEEP ), false );
	}

	/**
	 * Every kept failure, newest first.
	 *
	 * @return array<int, array{at: string, subject: string, error: string}>
	 */
	public static function all(): array {
		$list = get_option( self::OPTION, array() );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * How many failures happened in the last N hours.
	 *
	 * @param int $hours Hours back from now (IST).
	 */
	public static function count_recent( int $hours = 24 ): int {
		$since = Clock::now()->modify( '-' . $hours . ' hours' )->format( 'Y-m-d H:i:s' );
		$n     = 0;
		foreach ( self::all() as $row ) {
			if ( (string) ( $row['at'] ?? '' ) >= $since ) {
				++$n;
			}
		}
		return $n;
	}
}
