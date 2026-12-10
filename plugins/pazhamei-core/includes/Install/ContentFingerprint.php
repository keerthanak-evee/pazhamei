<?php
/**
 * ContentFingerprint: tell whether a page still holds the starter content the installer wrote.
 *
 * The installer stores an md5 "fingerprint" of the content it writes
 * (post meta _pz_starter_hash). If the page's content still has that
 * fingerprint, nobody edited it, so a newer version may replace it.
 *
 * Block attributes escape "--" as \u002d\u002d. Until 10 Dec 2026 the
 * installer created new pages without wp_slash(), and wp_insert_post()
 * strips one level of backslashes, so those pages were saved with a bare
 * "u002du002d". matches() puts the backslash back before comparing, so such
 * a page still counts as untouched (and its next refresh saves it correctly).
 *
 * Plain PHP, unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Install;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Starter-content fingerprints.
 */
final class ContentFingerprint {

	/**
	 * Fingerprint of content.
	 *
	 * @param string $content Post content.
	 */
	public static function of( string $content ): string {
		return md5( self::normalise( $content ) );
	}

	/**
	 * Same line endings, no outer whitespace, so two copies of the same content compare equal.
	 *
	 * @param string $content Post content.
	 */
	public static function normalise( string $content ): string {
		return trim( str_replace( "\r\n", "\n", $content ) );
	}

	/**
	 * Put back the backslash an unslashed save took off "\u002d" (an escaped "-" in block attributes).
	 *
	 * @param string $content Post content.
	 */
	public static function repair_stripped_escapes( string $content ): string {
		$backslash = chr( 92 );
		$content   = str_replace( $backslash . 'u002d', "\0", $content ); // Keep the good ones aside.
		$content   = str_replace( 'u002d', $backslash . 'u002d', $content );
		return str_replace( "\0", $backslash . 'u002d', $content );
	}

	/**
	 * Does this content still have the stored fingerprint (as saved, or once repaired)?
	 *
	 * @param string $stored  Stored fingerprint ('' = none).
	 * @param string $content Current content.
	 */
	public static function matches( string $stored, string $content ): bool {
		if ( '' === $stored ) {
			return false;
		}
		return self::of( $content ) === $stored || self::of( self::repair_stripped_escapes( $content ) ) === $stored;
	}
}
