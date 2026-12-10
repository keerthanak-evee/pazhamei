<?php
/**
 * SiteInfo: the kitchen's public contact details and delivery window, cleaned.
 *
 * These come from Pazhamei → Settings and appear in the footer, the header,
 * patterns, emails and share tags. Each one is optional: an empty or invalid
 * value comes back as '' and the page hides that item. Only the delivery window
 * and the support email have defaults, so they never disappear.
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
 * Clean public site details.
 */
final class SiteInfo {

	/** Default delivery window (owner will confirm the real one). */
	public const DEFAULT_WINDOW = '12:00–1:00 pm';

	/** One domain, one email (owner decision, 10 Dec 2026). */
	public const DEFAULT_EMAIL = 'support@pazhamei.com';

	/** Default share description. */
	public const DEFAULT_DESCRIPTION = 'Home-style Tamil lunches cooked fresh in our Guindy kitchen and delivered across Chennai, Monday to Saturday. Veg, non-veg or mixed, with trial, 6-day and 26-day plans.';

	/** Share title for the home page. */
	public const SHARE_TITLE = 'Pazhamei — Tamil lunch delivery in Chennai';

	/** The short message a WhatsApp chat starts with. */
	public const WHATSAPP_MESSAGE = 'Hi Pazhamei, I would like to know more about your lunch plans.';

	/** Setting keys this class reads. */
	public const KEYS = array( 'delivery_window', 'support_email', 'phone', 'whatsapp', 'fssai', 'instagram_url', 'facebook_url', 'share_description' );

	/**
	 * The clean values for every key.
	 *
	 * @param array<string, mixed> $settings Raw settings.
	 * @return array<string, string>
	 */
	public static function from( array $settings ): array {
		$text = static fn( string $key ): string => trim( preg_replace( '/\s+/u', ' ', (string) ( $settings[ $key ] ?? '' ) ) ?? '' );

		$window = $text( 'delivery_window' );
		$email  = strtolower( $text( 'support_email' ) );
		$desc   = $text( 'share_description' );

		return array(
			'delivery_window'   => '' !== $window ? $window : self::DEFAULT_WINDOW,
			'support_email'     => self::is_email( $email ) ? $email : self::DEFAULT_EMAIL,
			'phone'             => self::phone_digits( $text( 'phone' ) ) ? $text( 'phone' ) : '',
			'whatsapp'          => self::phone_digits( $text( 'whatsapp' ) ) ? $text( 'whatsapp' ) : '',
			'fssai'             => preg_match( '/^[0-9A-Za-z\- ]{4,30}$/', $text( 'fssai' ) ) ? $text( 'fssai' ) : '',
			'instagram_url'     => self::url( $text( 'instagram_url' ) ),
			'facebook_url'      => self::url( $text( 'facebook_url' ) ),
			'share_description' => '' !== $desc ? $desc : self::DEFAULT_DESCRIPTION,
		);
	}

	/**
	 * A phone number as international digits for links, e.g. "919840972110", or '' if not a phone number.
	 * A 10-digit Indian mobile (optionally with 0 or +91 in front) gets 91 added.
	 *
	 * @param string $phone As typed.
	 */
	public static function phone_digits( string $phone ): string {
		$digits = preg_replace( '/\D+/', '', $phone ) ?? '';
		if ( 11 === strlen( $digits ) && '0' === $digits[0] ) {
			$digits = substr( $digits, 1 );
		}
		if ( 10 === strlen( $digits ) ) {
			$digits = '91' . $digits;
		}
		return strlen( $digits ) >= 11 && strlen( $digits ) <= 15 ? $digits : '';
	}

	/**
	 * A tel: link, or '' if there is no phone number.
	 *
	 * @param string $phone As typed.
	 */
	public static function tel_href( string $phone ): string {
		$digits = self::phone_digits( $phone );
		return '' === $digits ? '' : 'tel:+' . $digits;
	}

	/**
	 * A wa.me chat link with the short starting message, or '' if there is no number.
	 *
	 * @param string $number As typed.
	 */
	public static function whatsapp_href( string $number ): string {
		$digits = self::phone_digits( $number );
		return '' === $digits ? '' : 'https://wa.me/' . $digits . '?text=' . rawurlencode( self::WHATSAPP_MESSAGE );
	}

	/**
	 * "FSSAI Lic. No. 12345678901234", or '' when not set.
	 *
	 * @param string $number Licence number.
	 */
	public static function fssai_line( string $number ): string {
		return '' === $number ? '' : 'FSSAI Lic. No. ' . $number;
	}

	/**
	 * Only https/http URLs are kept.
	 *
	 * @param string $url As typed.
	 */
	private static function url( string $url ): string {
		return preg_match( '#^https?://[^\s/$.?\#][^\s<>"]*$#i', $url ) ? $url : '';
	}

	/**
	 * A plain email address check.
	 *
	 * @param string $email Address.
	 */
	private static function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}
