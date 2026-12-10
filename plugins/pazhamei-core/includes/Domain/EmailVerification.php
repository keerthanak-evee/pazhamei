<?php
/**
 * EmailVerification: the rules for "confirm your email" links.
 *
 * A new account made with the sign-up form is unverified until its owner opens
 * the link we email. The link carries the user ID and a random secret. We keep
 * only an HMAC of the secret (signed with a site key) and the time it expires,
 * so a database reader cannot rebuild the link. The link works once, for
 * 24 hours; asking for a new link replaces the old one.
 *
 * Accounts made any other way (older accounts, test users, the owner, staff
 * made in wp-admin) have no verification flag at all and count as verified.
 *
 * Plain PHP, unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Verification link rules.
 */
final class EmailVerification {

	/** How long a link works, in seconds. */
	public const TTL = 86400; // 24 hours.

	/** Results of checking a link. */
	public const OK       = 'ok';
	public const EXPIRED  = 'expired';
	public const INVALID  = 'invalid';
	public const VERIFIED = 'already_verified';

	/**
	 * Is an account verified? Only an explicit "0" flag means no.
	 *
	 * @param mixed $flag The stored flag ('' or null when the account never had one).
	 */
	public static function is_verified( $flag ): bool {
		return '0' !== (string) $flag;
	}

	/**
	 * Build the token record we store for a fresh secret.
	 *
	 * @param string $secret Random secret (sent in the link, never stored).
	 * @param int    $now    Unix time.
	 * @param string $key    Site signing key.
	 * @return array{hash: string, expires: int}
	 */
	public static function record( string $secret, int $now, string $key ): array {
		return array(
			'hash'    => self::sign( $secret, $key ),
			'expires' => $now + self::TTL,
		);
	}

	/**
	 * Check a link's secret against what we stored.
	 *
	 * @param mixed  $flag   The account's verification flag.
	 * @param mixed  $stored The stored record (array with hash and expires), or nothing.
	 * @param string $secret The secret from the link.
	 * @param int    $now    Unix time.
	 * @param string $key    Site signing key.
	 * @return string One of the result constants.
	 */
	public static function check( $flag, $stored, string $secret, int $now, string $key ): string {
		if ( self::is_verified( $flag ) ) {
			return self::VERIFIED;
		}
		if ( ! is_array( $stored ) || empty( $stored['hash'] ) || ! isset( $stored['expires'] ) || '' === $secret ) {
			return self::INVALID; // No link outstanding (used, or replaced by a newer one).
		}
		if ( ! hash_equals( (string) $stored['hash'], self::sign( $secret, $key ) ) ) {
			return self::INVALID;
		}
		if ( $now > (int) $stored['expires'] ) {
			return self::EXPIRED;
		}
		return self::OK;
	}

	/**
	 * Split a link token "<user id>.<secret>".
	 *
	 * @param string $token From the link.
	 * @return array{0: int, 1: string} User ID (0 if malformed) and secret.
	 */
	public static function parse( string $token ): array {
		if ( ! preg_match( '/^([1-9]\d{0,19})\.([A-Za-z0-9]{32,64})$/', $token, $m ) ) {
			return array( 0, '' );
		}
		return array( (int) $m[1], $m[2] );
	}

	/**
	 * The words for each result, shown on the sign-in page.
	 *
	 * @param string $result One of the result constants.
	 */
	public static function message( string $result ): string {
		switch ( $result ) {
			case self::OK:
				return 'Thank you, your email is confirmed. You can sign in now.';
			case self::VERIFIED:
				return 'Your email is already confirmed. Please sign in.';
			case self::EXPIRED:
				return 'That link has expired (links work for 24 hours). Enter your email below and we’ll send a new one.';
		}
		return 'That link doesn’t work any more: it may have been used already, or a newer link was sent. Enter your email below and we’ll send a new one.';
	}

	/**
	 * HMAC of a secret.
	 *
	 * @param string $secret Secret.
	 * @param string $key    Site signing key.
	 */
	private static function sign( string $secret, string $key ): string {
		return hash_hmac( 'sha256', $secret, $key );
	}
}
