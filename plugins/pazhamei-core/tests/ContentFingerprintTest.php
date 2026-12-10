<?php
/**
 * Tests for ContentFingerprint: the installer recognises its own starter
 * content, including pages an older installer saved with stripped escapes.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Install\ContentFingerprint;
use PHPUnit\Framework\TestCase;

/**
 * Fingerprints, normalising and the stripped-escape repair.
 */
final class ContentFingerprintTest extends TestCase {

	/** Block markup as the pattern registry gives it: "--" escaped in the attribute JSON. */
	private static function starter(): string {
		$escaped = chr( 92 ) . 'u002d' . chr( 92 ) . 'u002d';
		return '<!-- wp:group {"className":"pz-auth__view pz-auth__view' . $escaped . 'register"} -->' . "\n"
			. '<div class="wp-block-group pz-auth__view pz-auth__view--register"><p>Hi</p></div>' . "\n"
			. '<!-- /wp:group -->';
	}

	public function test_same_content_matches_whatever_the_line_endings(): void {
		$stored = ContentFingerprint::of( self::starter() );
		$this->assertTrue( ContentFingerprint::matches( $stored, self::starter() ) );
		$this->assertTrue( ContentFingerprint::matches( $stored, "\n  " . str_replace( "\n", "\r\n", self::starter() ) . "\n" ) );
	}

	public function test_a_page_saved_without_its_backslashes_still_counts_as_untouched(): void {
		$stored   = ContentFingerprint::of( self::starter() );
		$stripped = str_replace( chr( 92 ), '', self::starter() ); // What wp_insert_post() did without wp_slash().
		$this->assertStringContainsString( 'pz-auth__viewu002du002dregister', $stripped );
		$this->assertTrue( ContentFingerprint::matches( $stored, $stripped ) );
		$this->assertSame( self::starter(), ContentFingerprint::repair_stripped_escapes( $stripped ) );
	}

	public function test_repair_leaves_good_escapes_alone(): void {
		$this->assertSame( self::starter(), ContentFingerprint::repair_stripped_escapes( self::starter() ) );
		$this->assertSame( '<p>No escapes here</p>', ContentFingerprint::repair_stripped_escapes( '<p>No escapes here</p>' ) );
	}

	public function test_edited_content_does_not_match(): void {
		$stored = ContentFingerprint::of( self::starter() );
		$this->assertFalse( ContentFingerprint::matches( $stored, str_replace( 'Hi', 'Hello', self::starter() ) ) );
		$this->assertFalse( ContentFingerprint::matches( $stored, str_replace( 'Hi', 'Hello', str_replace( chr( 92 ), '', self::starter() ) ) ) );
	}

	public function test_no_stored_fingerprint_never_matches(): void {
		$this->assertFalse( ContentFingerprint::matches( '', self::starter() ) );
		$this->assertFalse( ContentFingerprint::matches( '', '' ) );
	}
}
