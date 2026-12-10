<?php
/**
 * SignUp: the /register page, email verification and "Resend link".
 *
 * The sign-up form (pz/account-form, mode "register") posts to WooCommerce's
 * own registration handler, so WordPress core still creates the account and
 * hashes the password. Around it, this class:
 * - refuses bots (honeypot) and too many attempts from one visitor (rate limit);
 * - marks the new account unverified and emails a confirmation link instead of
 *   signing the person in (Services\EmailVerificationService);
 * - refuses to sign in an unverified account, with a "send a new link" link;
 * - opens the emailed link (?pz_verify=…) and shows the result on /sign-in;
 * - handles the "Resend link" form on /sign-in;
 * - sends /sign-in/?view=register to /register/ and signed-in people away from /register.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Woo;

use Pazhamei\Access\Portals;
use Pazhamei\Clock;
use Pazhamei\Domain\EmailVerification;
use Pazhamei\Services\ClientIp;
use Pazhamei\Services\EmailVerificationService;
use Pazhamei\Services\Honeypot;
use Pazhamei\Services\RateLimiter;
use Pazhamei\Services\TransientStore;
use WP_Error;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sign-up and email verification hooks.
 */
final class SignUp {

	/** The sign-up page's path. */
	public const PATH = '/register/';

	/** Query argument on /sign-in that carries a verification result. */
	public const RESULT_ARG = 'pz_verified';

	/** Results shown on /sign-in besides EmailVerification's: link sent, new link sent, too many tries. */
	public const SENT    = 'sent';
	public const RESENT  = 'resent';
	public const LIMITED = 'limited';

	/** Sign-up attempts allowed per visitor in the window. */
	public const LIMIT  = 10;
	public const WINDOW = 15 * 60;

	/** Nonce action of the Resend link form. */
	public const RESEND_NONCE = 'pz_resend_verification';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_process_registration_errors', array( self::class, 'guard_registration' ), 5, 1 );
		add_action( 'woocommerce_created_customer', array( self::class, 'after_created' ), 20, 1 ); // After AccountForms saved the fields (10).
		add_filter( 'woocommerce_registration_auth_new_customer', array( self::class, 'sign_in_new_customer' ), 10, 1 );
		add_filter( 'woocommerce_email_enabled_customer_new_account', array( self::class, 'new_account_email' ), 10, 1 );
		add_filter( 'authenticate', array( self::class, 'refuse_unverified' ), 99, 1 ); // After every sign-in method.
		add_action( 'template_redirect', array( self::class, 'handle_requests' ), 2 );
	}

	/**
	 * Is this request our sign-up form?
	 */
	private static function is_our_form(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks its register nonce; this only asks which form it was.
		return isset( $_POST['register'], $_POST['pz_mobile'] );
	}

	/**
	 * Honeypot and rate limit, before WooCommerce creates anything.
	 *
	 * @param WP_Error $errors Errors so far.
	 * @return WP_Error
	 */
	public static function guard_registration( $errors ) {
		if ( ! $errors instanceof WP_Error ) {
			$errors = new WP_Error();
		}
		if ( ! self::is_our_form() ) {
			return $errors;
		}
		$limiter = new RateLimiter( new TransientStore(), self::LIMIT, self::WINDOW );
		if ( ! $limiter->attempt( 'pz_rl_signup_' . ClientIp::current_hash(), Clock::now()->getTimestamp() ) ) {
			$errors->add( 'pz_too_many', __( 'Too many sign-up attempts. Please wait 15 minutes and try again.', 'pazhamei-core' ) );
			return $errors;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only check of the hidden field.
		if ( Honeypot::is_tripped( wp_unslash( $_POST ) ) ) {
			$errors->add( 'pz_bot', __( 'Sorry, we couldn’t create your account. Please try again.', 'pazhamei-core' ) );
		}
		return $errors;
	}

	/**
	 * A new account from our form: unverified, first link emailed.
	 *
	 * @param int $customer_id New user.
	 */
	public static function after_created( $customer_id ): void {
		if ( self::is_our_form() ) {
			EmailVerificationService::start( (int) $customer_id );
		}
	}

	/**
	 * Don't sign in a new account from our form: it must confirm its email first.
	 *
	 * @param bool $sign_in WooCommerce's choice.
	 */
	public static function sign_in_new_customer( $sign_in ) {
		if ( ! self::is_our_form() ) {
			return $sign_in;
		}
		// WooCommerce only redirects after signing someone in, so we send our
		// new (signed-out) account to "Check your email" ourselves.
		wp_safe_redirect( self::after_registration_url() );
		exit;
	}

	/**
	 * WooCommerce's own "account created" email is not sent for our sign-ups:
	 * the confirmation email is the one that matters.
	 *
	 * @param bool $enabled Whether the email is on.
	 */
	public static function new_account_email( $enabled ) {
		return self::is_our_form() ? false : $enabled;
	}

	/**
	 * Refuse to sign in an account whose email isn't confirmed.
	 *
	 * @param WP_User|WP_Error|null $user Result so far.
	 * @return WP_User|WP_Error|null
	 */
	public static function refuse_unverified( $user ) {
		if ( ! $user instanceof WP_User || EmailVerificationService::is_verified( (int) $user->ID ) ) {
			return $user;
		}
		$resend = add_query_arg( array( 'view' => 'resend', 'email' => rawurlencode( $user->user_email ) ), home_url( '/sign-in/' ) );
		return new WP_Error(
			'pz_unverified',
			sprintf(
				/* translators: %s: link to send a new confirmation email. */
				__( 'Please confirm your email address first: open the link we emailed you. Can’t find it? <a href="%s">Resend link</a>.', 'pazhamei-core' ),
				esc_url( $resend )
			)
		);
	}

	/**
	 * The verification link, the Resend form and the /register redirects.
	 */
	public static function handle_requests(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The link's own secret is the check.
		if ( isset( $_GET[ EmailVerificationService::ARG ] ) && is_string( $_GET[ EmailVerificationService::ARG ] ) ) {
			$result = EmailVerificationService::confirm( sanitize_text_field( wp_unslash( $_GET[ EmailVerificationService::ARG ] ) ) );
			self::back_to_sign_in( $result );
		}
		// phpcs:enable

		if ( isset( $_POST[ self::RESEND_NONCE ] ) ) {
			check_admin_referer( self::RESEND_NONCE, self::RESEND_NONCE );
			$email = isset( $_POST['pz_resend_email'] ) ? sanitize_email( wp_unslash( (string) $_POST['pz_resend_email'] ) ) : '';
			self::back_to_sign_in( EmailVerificationService::resend( $email ) ? self::RESENT : self::LIMITED );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a page.
		if ( is_page( 'sign-in' ) && isset( $_GET['view'] ) && 'register' === $_GET['view'] && ! is_user_logged_in() && empty( $_POST ) ) {
			wp_safe_redirect( home_url( self::PATH ), 301 );
			exit;
		}
		if ( is_page( 'register' ) && is_user_logged_in() ) {
			wp_safe_redirect( home_url( Portals::landing_path( (array) wp_get_current_user()->roles ) ) );
			exit;
		}
	}

	/**
	 * Is the current page the sign-up page?
	 */
	public static function is_register_page(): bool {
		return is_page( 'register' );
	}

	/**
	 * What to tell someone who has just signed up (shown on /sign-in).
	 */
	public static function after_registration_url(): string {
		return add_query_arg( self::RESULT_ARG, self::SENT, home_url( '/sign-in/' ) );
	}

	/**
	 * The message for a result on /sign-in, and whether it's good news.
	 *
	 * @param string $result Result key.
	 * @return array{0: string, 1: bool}|null Message and "is success", or null for an unknown key.
	 */
	public static function result_message( string $result ): ?array {
		switch ( $result ) {
			case self::SENT:
				return array( __( 'Your account is created. We’ve emailed you a link to confirm your email address: open it, then sign in here. The link works for 24 hours.', 'pazhamei-core' ), true );
			case self::RESENT:
				return array( __( 'If that email belongs to an account that still needs confirming, we’ve sent a new link. Check your inbox (and spam folder).', 'pazhamei-core' ), true );
			case self::LIMITED:
				return array( __( 'Too many requests. Please wait 15 minutes and try again.', 'pazhamei-core' ), false );
			case EmailVerification::OK:
			case EmailVerification::VERIFIED:
				return array( EmailVerification::message( $result ), true );
			case EmailVerification::EXPIRED:
			case EmailVerification::INVALID:
				return array( EmailVerification::message( $result ), false );
		}
		return null;
	}

	/**
	 * Go to /sign-in with a result to show.
	 *
	 * @param string $result Result key.
	 */
	private static function back_to_sign_in( string $result ): void {
		$args = array( self::RESULT_ARG => $result );
		if ( in_array( $result, array( EmailVerification::EXPIRED, EmailVerification::INVALID ), true ) ) {
			$args['view'] = 'resend';
		}
		wp_safe_redirect( add_query_arg( $args, home_url( '/sign-in/' ) ) );
		exit;
	}
}
