<?php
/**
 * SiteText: puts the current setting values into page text when a page is drawn.
 *
 * Patterns, pages and the footer mark a value like this:
 *   <span data-pz="delivery_window">12:00–1:00 pm</span>
 *   <a data-pz="support_email" href="mailto:support@pazhamei.com">support@pazhamei.com</a>
 * The text in the page is only what the editor shows; on the live site it is
 * replaced with the value from Pazhamei → Settings, so one setting changes
 * every place at once (hero, footer, FAQ, About Us). Links get a fresh
 * mailto: / tel: / wa.me address too. A link whose setting is empty is
 * removed.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Storefront;

use Pazhamei\Domain\SiteInfo;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Live setting values in page text.
 */
final class SiteText {

	/** Keys a page may use. */
	private const KEYS = array( 'delivery_window', 'support_email', 'phone', 'whatsapp' );

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'render_block', array( self::class, 'render_block' ), 20, 1 );
	}

	/**
	 * Replace marked values in one block's HTML.
	 *
	 * @param string $html Block HTML.
	 */
	public static function render_block( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'data-pz=' ) ) {
			return $html;
		}
		$values = array();
		foreach ( self::KEYS as $key ) {
			$values[ $key ] = Settings::site( $key );
		}
		return self::fill( $html, $values );
	}

	/**
	 * Fill the values into HTML (plain PHP, unit-tested).
	 *
	 * @param string                $html   HTML with data-pz markers.
	 * @param array<string, string> $values Clean values by key.
	 */
	public static function fill( string $html, array $values ): string {
		// Links first: <a ... data-pz="key" ...>text</a>.
		$removed = false;
		$html    = (string) preg_replace_callback(
			'#<a\b([^>]*)\bdata-pz="([a-z_]+)"([^>]*)>(.*?)</a>#s',
			static function ( array $m ) use ( $values, &$removed ): string {
				$key   = $m[2];
				$value = $values[ $key ] ?? null;
				if ( null === $value ) {
					return $m[0];
				}
				$href = self::href( $key, $value );
				if ( '' === $href ) {
					$removed = true;
					return '';
				}
				$attrs = preg_replace( '#\shref="[^"]*"#', '', $m[1] . ' data-pz="' . $key . '"' . $m[3] );
				// A WhatsApp link keeps its own words ("WhatsApp"); the others show the value.
				$text = 'whatsapp' === $key ? $m[4] : self::attr( $value );
				return '<a' . $attrs . ' href="' . self::attr( $href ) . '">' . $text . '</a>';
			},
			$html
		);

		// A removed link can leave its " · " separator at the edge of a line: drop it.
		if ( $removed ) {
			$html = self::tidy_separators( $html );
		}

		// Then plain text: <span data-pz="key">text</span>.
		return (string) preg_replace_callback(
			'#<span\b([^>]*)\bdata-pz="([a-z_]+)"([^>]*)>(.*?)</span>#s',
			static function ( array $m ) use ( $values ): string {
				$value = $values[ $m[2] ] ?? null;
				return null === $value ? $m[0] : '<span' . $m[1] . 'data-pz="' . $m[2] . '"' . $m[3] . '>' . self::attr( $value ) . '</span>';
			},
			$html
		);
	}

	/**
	 * Remove a " · " left at the start or end of a line (next to a tag such as
	 * <td>, <p>, <br> or </td>) after a link was taken out, and a <br> that now
	 * starts a cell or paragraph.
	 *
	 * @param string $html HTML.
	 */
	public static function tidy_separators( string $html ): string {
		$html = (string) preg_replace( '#(<(?:td|p|li|div|span)\b[^>]*>|<br\s*/?>)[ \t]*·[ \t]*#u', '$1', $html );
		$html = (string) preg_replace( '#[ \t]*·[ \t]*(<br\s*/?>|</(?:td|p|li|div|span)>)#u', '$1', $html );
		return (string) preg_replace( '#(<(?:td|p|li)\b[^>]*>)<br\s*/?>#', '$1', $html );
	}

	/**
	 * Escape a value for HTML text or an attribute.
	 *
	 * @param string $value Value.
	 */
	private static function attr( string $value ): string {
		return htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	}

	/**
	 * The link address for a key.
	 *
	 * @param string $key   Setting key.
	 * @param string $value Clean value.
	 */
	private static function href( string $key, string $value ): string {
		if ( '' === $value ) {
			return '';
		}
		switch ( $key ) {
			case 'support_email':
				return 'mailto:' . $value;
			case 'phone':
				return SiteInfo::tel_href( $value );
			case 'whatsapp':
				return SiteInfo::whatsapp_href( $value );
		}
		return '';
	}
}
