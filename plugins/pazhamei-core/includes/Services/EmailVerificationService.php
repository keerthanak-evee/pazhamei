<?php
/**
 * EmailVerificationService: sends and checks "confirm your email" links.
 *
 * - start(): a new sign-up is marked unverified and gets its first link.
 * - send(): a fresh link (the old one stops working), emailed through our
 *   WooCommerce email class "verify_email" and recorded in the sent log.
 * - confirm(): checks a link (Domain\EmailVerification) and, if it is good,
 *   marks the account verified and throws the link away (single use).
 * - resend(): the "Resend link" form; rate-limited per visitor and always gives
 *   the same answer, so it never reveals whether an email has an account.
 *
 * The flag and the link live in user meta; accounts without the flag count as
 * verified (older accounts, test users, the owner).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Services;

use Pazhamei\Clock;
use Pazhamei\Domain\EmailVerification;
use Pazhamei\Emails\Boot as EmailBoot;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Verification links for new accounts.
 */
final class EmailVerificationService {

	/** User meta: '0' = waiting for the email to be confirmed, '1' = confirmed. Missing = verified. */
	public const FLAG = '_pz_email_verified';

	/** User meta: the outstanding link (HMAC and expiry). */
	public const TOKEN = '_pz_email_verify';

	/** Query argument the emailed link carries. */
	public const ARG = 'pz_verify';

	/** Resend: attempts per visitor. */
	public const RESEND_LIMIT  = 5;
	public const RESEND_WINDOW = 15 * 60;

	/**
	 * Is this account's email confirmed?
	 *
	 * @param int $user_id User (0 = nobody).
	 */
	public static function is_verified( int $user_id ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}
		return EmailVerification::is_verified( get_user_meta( $user_id, self::FLAG, true ) );
	}

	/**
	 * A new sign-up: mark it unverified and send the first link.
	 *
	 * @param int $user_id New user.
	 */
	public static function start( int $user_id ): bool {
		update_user_meta( $user_id, self::FLAG, '0' );
		return self::send( $user_id );
	}

	/**
	 * Make a fresh link (replacing any older one) and email it.
	 *
	 * @param int $user_id User.
	 * @return bool True if the email went out.
	 */
	public static function send( int $user_id ): bool {
		if ( self::is_verified( $user_id ) ) {
			return false;
		}
		$secret = wp_generate_password( 40, false, false );
		update_user_meta( $user_id, self::TOKEN, EmailVerification::record( $secret, Clock::now()->getTimestamp(), self::key() ) );

		$url = self::link( $user_id, $secret );
		return EmailBoot::notifications()->verify_email( $user_id, substr( hash( 'sha256', $secret ), 0, 16 ), $url );
	}

	/**
	 * The link for a user and secret.
	 *
	 * @param int    $user_id User.
	 * @param string $secret  Secret.
	 */
	public static function link( int $user_id, string $secret ): string {
		return add_query_arg( self::ARG, $user_id . '.' . $secret, home_url( '/sign-in/' ) );
	}

	/**
	 * Check a link and, if it is good, confirm the account (the link is then used up).
	 *
	 * @param string $token "<user id>.<secret>" from the link.
	 * @return string One of the EmailVerification result constants.
	 */
	public static function confirm( string $token ): string {
		list( $user_id, $secret ) = EmailVerification::parse( $token );
		if ( $user_id <= 0 || ! get_userdata( $user_id ) ) {
			return EmailVerification::INVALID;
		}
		$result = EmailVerification::check(
			get_user_meta( $user_id, self::FLAG, true ),
			get_user_meta( $user_id, self::TOKEN, true ),
			$secret,
			Clock::now()->getTimestamp(),
			self::key()
		);
		if ( EmailVerification::OK === $result ) {
			update_user_meta( $user_id, self::FLAG, '1' );
			delete_user_meta( $user_id, self::TOKEN );
		}
		return $result;
	}

	/**
	 * An admin confirms the account by hand ("Mark as verified" in /manage).
	 * The outstanding link stops working.
	 *
	 * @param int $user_id User.
	 */
	public static function mark_verified( int $user_id ): void {
		update_user_meta( $user_id, self::FLAG, '1' );
		delete_user_meta( $user_id, self::TOKEN );
	}

	/**
	 * "Resend link": send a new link if this email belongs to an unverified account.
	 * Always looks the same to the visitor.
	 *
	 * @param string $email Typed email.
	 * @return bool False only when the visitor is over the rate limit.
	 */
	public static function resend( string $email ): bool {
		$limiter = new RateLimiter( new TransientStore(), self::RESEND_LIMIT, self::RESEND_WINDOW );
		if ( ! $limiter->attempt( 'pz_rl_verify_' . ClientIp::current_hash(), Clock::now()->getTimestamp() ) ) {
			return false;
		}
		$user = get_user_by( 'email', sanitize_email( $email ) );
		if ( $user && ! self::is_verified( (int) $user->ID ) ) {
			self::send( (int) $user->ID );
		}
		return true;
	}

	/**
	 * The site key that signs links.
	 */
	private static function key(): string {
		return wp_salt( 'auth' ) . '|pz_email_verify';
	}
}
