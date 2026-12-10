<?php
/**
 * Sender: every site email comes From, and replies go To, the support address.
 *
 * One domain, one email (owner decision, 10 Dec 2026): the From address of
 * WordPress and WooCommerce emails, and a Reply-To on any email that doesn't
 * already set its own, use the "Support email" setting (support@pazhamei.com
 * by default). Admin emails about an enquiry or ticket keep their Reply-To
 * (the visitor), so the owner can answer them directly.
 *
 * Note: FluentSMTP can force its own From address in its connection settings;
 * set the same address there.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Emails;

use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From and Reply-To.
 */
final class Sender {

	/** Name shown as the sender. */
	public const NAME = 'Pazhamei';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'wp_mail_from', array( self::class, 'address' ), 20 );
		add_filter( 'wp_mail_from_name', array( self::class, 'name' ), 20 );
		add_filter( 'woocommerce_email_from_address', array( self::class, 'address' ), 20 );
		add_filter( 'woocommerce_email_from_name', array( self::class, 'name' ), 20 );
		add_filter( 'wp_mail', array( self::class, 'reply_to' ), 998 ); // Just before MailGuard (999).
	}

	/**
	 * The support address.
	 */
	public static function address(): string {
		return Settings::site( 'support_email' );
	}

	/**
	 * The sender name.
	 */
	public static function name(): string {
		return self::NAME;
	}

	/**
	 * Add "Reply-To: Pazhamei <support>" unless the email already has a Reply-To.
	 *
	 * @param array<string, mixed> $args wp_mail() arguments.
	 * @return array<string, mixed>
	 */
	public static function reply_to( $args ) {
		if ( ! is_array( $args ) ) {
			return $args;
		}
		$args['headers'] = self::with_reply_to( $args['headers'] ?? array(), self::NAME . ' <' . self::address() . '>' );
		return $args;
	}

	/**
	 * Headers with a Reply-To added if there was none (plain PHP, unit-tested).
	 *
	 * @param string|string[] $headers  wp_mail headers (string with line breaks, or a list).
	 * @param string          $reply_to "Name <address>".
	 * @return string|string[]
	 */
	public static function with_reply_to( $headers, string $reply_to ) {
		$list = is_array( $headers ) ? $headers : preg_split( "/\r\n|\n|\r/", (string) $headers, -1, PREG_SPLIT_NO_EMPTY );
		foreach ( (array) $list as $line ) {
			if ( 0 === stripos( ltrim( (string) $line ), 'reply-to:' ) ) {
				return $headers;
			}
		}
		if ( is_array( $headers ) ) {
			$headers[] = 'Reply-To: ' . $reply_to;
			return $headers;
		}
		$headers = rtrim( (string) $headers );
		return ( '' === $headers ? '' : $headers . "\r\n" ) . 'Reply-To: ' . $reply_to . "\r\n";
	}
}
