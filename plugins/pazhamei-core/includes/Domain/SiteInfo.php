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

	/** Default delivery window (owner, 17 Dec 2026: lunch by 11:30 AM, Monday to Saturday). */
	public const DEFAULT_WINDOW = 'by 11:30 AM';

	/** One domain, one email (owner decision, 10 Dec 2026). */
	public const DEFAULT_EMAIL = 'support@pazhamei.com';

	/** Default share description. */
	public const DEFAULT_DESCRIPTION = 'Home-style Tamil lunches cooked fresh in our Porur kitchen and delivered across Chennai, Monday to Saturday. Veg, non-veg or mixed, with trial, 6-day and 26-day plans.';

	/** Share title for the home page. */
	public const SHARE_TITLE = 'Pazhamei — Tamil lunch delivery in Chennai';

	/** The message a WhatsApp chat starts with, when the "WhatsApp message" setting is empty. */
	public const WHATSAPP_MESSAGE = 'Hi Pazhamei, I\'d like to know more about your plans.';

	/** Setting keys this class reads. */
	public const KEYS = array(
		'delivery_window',
		'support_email',
		'phone',
		'whatsapp',
		'whatsapp_message',
		'support_hours',
		'fssai',
		'instagram_url',
		'facebook_url',
		'maps_url',
		'grievance_name',
		'grievance_designation',
		'grievance_email',
		'share_description',
	);

	/** The grievance officer section shows only when all three of these are filled (never a placeholder). */
	public const GRIEVANCE_KEYS = array( 'grievance_name', 'grievance_designation', 'grievance_email' );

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
			'whatsapp'          => self::whatsapp( $text( 'whatsapp' ) ),
			'whatsapp_message'  => '' !== self::short_text( $text( 'whatsapp_message' ) ) ? self::short_text( $text( 'whatsapp_message' ) ) : self::WHATSAPP_MESSAGE,
			'support_hours'     => self::short_text( $text( 'support_hours' ) ),
			'fssai'             => preg_match( '/^[0-9A-Za-z\- ]{4,30}$/', $text( 'fssai' ) ) ? $text( 'fssai' ) : '',
			'instagram_url'     => self::url( $text( 'instagram_url' ) ),
			'facebook_url'      => self::url( $text( 'facebook_url' ) ),
			'maps_url'          => self::url( $text( 'maps_url' ) ),
			'grievance_name'        => self::short_text( $text( 'grievance_name' ) ),
			'grievance_designation' => self::short_text( $text( 'grievance_designation' ) ),
			'grievance_email'       => self::is_email( strtolower( $text( 'grievance_email' ) ) ) ? strtolower( $text( 'grievance_email' ) ) : '',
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
	 * A wa.me chat link (https://wa.me/<number>?text=<message>), or '' if there is no number.
	 * An owner's own chat link (wa.me/message/…) is used as it is: it can't carry our message.
	 *
	 * @param string $number  As typed.
	 * @param string $message Starting message; empty = WHATSAPP_MESSAGE.
	 */
	public static function whatsapp_href( string $number, string $message = '' ): string {
		if ( self::is_whatsapp_link( $number ) ) {
			return $number; // The owner's own chat link (it carries its own starting message).
		}
		$digits = self::phone_digits( $number );
		return '' === $digits ? '' : 'https://wa.me/' . $digits . '?text=' . rawurlencode( '' !== $message ? $message : self::WHATSAPP_MESSAGE );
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
	 * The WhatsApp setting: a phone number, or a WhatsApp chat link
	 * (https://wa.me/… or https://api.whatsapp.com/…). Anything else is ''.
	 *
	 * @param string $value As typed.
	 */
	private static function whatsapp( string $value ): string {
		if ( self::is_whatsapp_link( $value ) ) {
			return $value;
		}
		return self::phone_digits( $value ) ? $value : '';
	}

	/**
	 * True for a https WhatsApp chat link.
	 *
	 * @param string $value As typed.
	 */
	public static function is_whatsapp_link( string $value ): bool {
		return 1 === preg_match( '#^https://(wa\.me|api\.whatsapp\.com)/[A-Za-z0-9_\-/?=&%.]+$#', $value );
	}

	/**
	 * The words a WhatsApp link shows: always "Chat with PAZHAMEI" (the phone row shows the number).
	 *
	 * @param string $value Clean WhatsApp setting.
	 */
	public static function whatsapp_label( string $value ): string {
		return '' === $value ? '' : 'Chat with PAZHAMEI';
	}

	/**
	 * The cut-off time from the cutoff_time setting ("20:00") as the pages write it: "8:00 PM".
	 *
	 * @param string $time HH:MM (24-hour).
	 */
	public static function cutoff_label( string $time ): string {
		if ( ! preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', trim( $time ), $m ) ) {
			return '8:00 PM';
		}
		$hour = (int) $m[1];
		return ( 0 === $hour % 12 ? 12 : $hour % 12 ) . ':' . $m[2] . ( $hour < 12 ? ' AM' : ' PM' );
	}

	/**
	 * True when the grievance officer's name, designation and email are all set.
	 *
	 * @param array<string, string> $clean Values from from().
	 */
	public static function has_grievance_officer( array $clean ): bool {
		foreach ( self::GRIEVANCE_KEYS as $key ) {
			if ( '' === ( $clean[ $key ] ?? '' ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Short plain text (names, hours): no tags, at most 100 characters, else ''.
	 *
	 * @param string $value As typed.
	 */
	private static function short_text( string $value ): string {
		return ( mb_strlen( $value ) <= 100 && false === strpbrk( $value, '<>' ) ) ? $value : '';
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
