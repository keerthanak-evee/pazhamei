<?php
/**
 * MailGuard: no test email ever reaches a real customer.
 *
 * A global wp_mail filter (priority 999, so it runs after every other filter)
 * covers every email the site sends: WordPress password resets, WooCommerce
 * emails and ours. On any environment other than production, every recipient
 * except the site admin address is replaced by the admin address, and the
 * subject starts with "[TEST → original@address]". Cc and Bcc recipients are
 * removed (they are listed in the subject too). Mail to the admin address is
 * left alone. On production nothing changes.
 *
 * rewrite() is plain PHP and unit-tested; register() is the WordPress part.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The email guard.
 */
final class MailGuard {

	/**
	 * Add the filter.
	 */
	public static function register(): void {
		add_filter( 'wp_mail', array( self::class, 'filter' ), 999 );
	}

	/**
	 * The wp_mail filter.
	 *
	 * @param mixed $args wp_mail arguments (to, subject, message, headers, attachments).
	 * @return mixed
	 */
	public static function filter( $args ) {
		if ( ! is_array( $args ) ) {
			return $args;
		}
		return self::rewrite( $args, wp_get_environment_type(), (string) get_option( 'admin_email' ) );
	}

	/**
	 * Rewrite the arguments of one email.
	 *
	 * @param array<string, mixed> $args        wp_mail arguments.
	 * @param string               $environment production, staging, development or local.
	 * @param string               $admin_email The site admin address.
	 * @return array<string, mixed>
	 */
	public static function rewrite( array $args, string $environment, string $admin_email ): array {
		if ( 'production' === $environment || '' === $admin_email ) {
			return $args;
		}

		$recipients = self::addresses( $args['to'] ?? array() );
		$headers    = $args['headers'] ?? array();
		$headers    = is_array( $headers ) ? $headers : preg_split( '/\r\n|\r|\n/', (string) $headers );

		$kept    = array();
		$cc      = array();
		foreach ( (array) $headers as $header ) {
			if ( preg_match( '/^\s*(cc|bcc)\s*:\s*(.*)$/i', (string) $header, $m ) ) {
				$cc = array_merge( $cc, self::addresses( $m[2] ) );
				continue; // Dropped: no copy may leave the site.
			}
			if ( '' !== trim( (string) $header ) ) {
				$kept[] = $header;
			}
		}

		$outside = array();
		foreach ( array_merge( $recipients, $cc ) as $address ) {
			if ( 0 !== strcasecmp( $address, $admin_email ) ) {
				$outside[ strtolower( $address ) ] = $outside[ strtolower( $address ) ] ?? $address; // The first spelling wins.
			}
		}
		if ( ! $outside && ! $cc ) {
			$args['headers'] = $kept;
			return $args; // Only the admin: leave it alone.
		}

		$args['to']      = array( $admin_email );
		$args['headers'] = $kept;
		if ( $outside ) {
			$args['subject'] = '[TEST → ' . implode( ', ', array_values( $outside ) ) . '] ' . (string) ( $args['subject'] ?? '' );
		}
		return $args;
	}

	/**
	 * Plain addresses from a "to" value: a list, or text like "Name <a@b.c>, d@e.f".
	 *
	 * @param mixed $value String or array of strings.
	 * @return string[]
	 */
	private static function addresses( $value ): array {
		$parts = is_array( $value ) ? $value : explode( ',', (string) $value );
		$out   = array();
		foreach ( $parts as $part ) {
			$part = trim( (string) $part );
			if ( preg_match( '/<([^>]+)>/', $part, $m ) ) {
				$part = trim( $m[1] );
			}
			if ( '' !== $part ) {
				$out[] = $part;
			}
		}
		return $out;
	}
}
