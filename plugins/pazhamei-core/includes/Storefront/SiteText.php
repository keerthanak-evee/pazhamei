<?php
/**
 * SiteText: puts the current setting values into page text when a page is drawn.
 *
 * Patterns, pages and the footer mark a value like this:
 *   <span data-pz="delivery_window">12:00–1:00 pm</span>
 *   <a data-pz="support_email" href="mailto:support@pazhamei.com">support@pazhamei.com</a>
 * The text in the page is only what the editor shows; on the live site it is
 * replaced with the value from Pazhamei → Settings, so one setting changes
 * every place at once (hero, footer, FAQ, About Us, policies). Links get a
 * fresh mailto: / tel: / wa.me address too. A link whose setting is empty is
 * removed.
 *
 * Optional words around a value (content pages, 17 Dec 2026):
 *   <span data-pz-if="phone"> or <a data-pz="phone" href="…">…</a></span>
 * is removed whole while that setting is empty, so no "or ." is left. A block
 * with the class "pz-if-<key>" (e.g. pz-if-grievance) is left out of the
 * page while its setting is empty. "grievance" means all three grievance
 * officer settings are filled.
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
	private const KEYS = array( 'delivery_window', 'support_email', 'phone', 'whatsapp', 'whatsapp_message', 'support_hours', 'maps_url', 'instagram_url', 'facebook_url', 'grievance_name', 'grievance_designation', 'grievance_email' );

	/** Links that keep their own words (the value is only the address). */
	private const OWN_WORDS = array( 'whatsapp', 'maps_url', 'instagram_url', 'facebook_url' );

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_filter( 'render_block', array( self::class, 'render_block' ), 20, 2 );
	}

	/**
	 * Replace marked values in one block's HTML.
	 *
	 * @param string               $html  Block HTML.
	 * @param array<string, mixed> $block The block.
	 */
	public static function render_block( $html, $block = array() ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'data-pz' ) && false === strpos( $html, 'pz-if-' ) ) {
			return $html;
		}
		$values = self::values();

		$class = is_array( $block ) ? (string) ( $block['attrs']['className'] ?? '' ) : '';
		if ( '' !== $class && ! self::block_shown( $class, $values ) ) {
			return '';
		}
		return false === strpos( $html, 'data-pz' ) ? $html : self::fill( $html, $values );
	}

	/**
	 * The current values, by key (plus "cutoff_time" and "grievance").
	 *
	 * @return array<string, string>
	 */
	private static function values(): array {
		$values = array();
		foreach ( self::KEYS as $key ) {
			$values[ $key ] = Settings::site( $key );
		}
		$values['cutoff_time'] = SiteInfo::cutoff_label( (string) Settings::get( 'cutoff_time' ) );
		$values['social']      = ( '' !== $values['instagram_url'] || '' !== $values['facebook_url'] ) ? '1' : '';
		$values['grievance']   = SiteInfo::has_grievance_officer( $values ) ? '1' : '';
		return $values;
	}

	/**
	 * False when a block's class names a "pz-if-<key>" whose value is empty.
	 *
	 * @param string                $class_name Block className attribute.
	 * @param array<string, string> $values     Values by key.
	 */
	public static function block_shown( string $class_name, array $values ): bool {
		if ( ! preg_match_all( '/(?:^|\s)pz-if-([a-z_]+)(?=\s|$)/', $class_name, $m ) ) {
			return true;
		}
		foreach ( $m[1] as $key ) {
			if ( '' === ( $values[ $key ] ?? '' ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Fill the values into HTML (plain PHP, unit-tested).
	 *
	 * @param string                $html   HTML with data-pz markers.
	 * @param array<string, string> $values Clean values by key.
	 */
	public static function fill( string $html, array $values ): string {
		// Optional words first: <span data-pz-if="key">…</span> goes when the value is empty.
		// The inside may hold links and plain <span>s, but no other data-pz-if.
		$html = (string) preg_replace_callback(
			'#<span\b[^>]*\bdata-pz-if="([a-z_]+)"[^>]*>((?:(?!</?span\b).|<span\b[^>]*>[^<]*</span>)*?)</span>#s',
			static function ( array $m ) use ( $values ): string {
				if ( ! array_key_exists( $m[1], $values ) ) {
					return $m[0];
				}
				return '' === $values[ $m[1] ] ? '' : $m[0];
			},
			$html
		);

		// Links: <a ... data-pz="key" ...>text</a>.
		$removed = false;
		$html    = (string) preg_replace_callback(
			'#<a\b([^>]*)\bdata-pz="([a-z_]+)"([^>]*)>(.*?)</a>#s',
			static function ( array $m ) use ( $values, &$removed ): string {
				$key   = $m[2];
				$value = $values[ $key ] ?? null;
				if ( null === $value ) {
					return $m[0];
				}
				$href = self::href( $key, $value, (string) ( $values['whatsapp_message'] ?? '' ) );
				if ( '' === $href ) {
					$removed = true;
					return '';
				}
				$attrs = preg_replace( '#\shref="[^"]*"#', '', $m[1] . ' data-pz="' . $key . '"' . $m[3] );
				// WhatsApp and Maps links keep their own words ("WhatsApp"); the others show the value.
				$text = in_array( $key, self::OWN_WORDS, true ) ? $m[4] : self::attr( $value );
				return '<a ' . trim( (string) $attrs ) . ' href="' . self::attr( $href ) . '">' . $text . '</a>';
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
	private static function href( string $key, string $value, string $message = '' ): string {
		if ( '' === $value ) {
			return '';
		}
		switch ( $key ) {
			case 'support_email':
			case 'grievance_email':
				return 'mailto:' . $value;
			case 'maps_url':
			case 'instagram_url':
			case 'facebook_url':
				return $value;
			case 'phone':
				return SiteInfo::tel_href( $value );
			case 'whatsapp':
				return SiteInfo::whatsapp_href( $value, $message );
		}
		return '';
	}
}
