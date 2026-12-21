<?php
/**
 * Tests for EmailVerification: the sign-up confirmation link (feedback fixes, 10 Dec 2026).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\EmailVerification as V;
use Pazhamei\Services\CheckoutCheck;
use Pazhamei\Tests\Fakes\TestKit;
use PHPUnit\Framework\TestCase;

/**
 * A new account is unverified until its signed, single-use, 24-hour link is opened.
 */
final class EmailVerificationTest extends TestCase {

	private const KEY    = 'test-signing-key';
	private const SECRET = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789abcd';
	private const NOW    = 1796100000;

	public function test_only_an_explicit_zero_flag_means_unverified(): void {
		$this->assertFalse( V::is_verified( '0' ) );
		$this->assertFalse( V::is_verified( 0 ) );
		$this->assertTrue( V::is_verified( '' ), 'Accounts made before sign-up verification count as verified' );
		$this->assertTrue( V::is_verified( null ) );
		$this->assertTrue( V::is_verified( '1' ) );
	}

	public function test_a_valid_link_works(): void {
		$stored = V::record( self::SECRET, self::NOW, self::KEY );
		$this->assertSame( V::OK, V::check( '0', $stored, self::SECRET, self::NOW + 60, self::KEY ) );
		$this->assertStringNotContainsString( self::SECRET, (string) $stored['hash'], 'The secret itself is never stored' );
	}

	public function test_the_link_expires_after_24_hours(): void {
		$stored = V::record( self::SECRET, self::NOW, self::KEY );
		$this->assertSame( V::OK, V::check( '0', $stored, self::SECRET, self::NOW + 86400, self::KEY ) );
		$this->assertSame( V::EXPIRED, V::check( '0', $stored, self::SECRET, self::NOW + 86401, self::KEY ) );
	}

	public function test_a_used_link_does_not_work_again(): void {
		$stored = V::record( self::SECRET, self::NOW, self::KEY );
		$this->assertSame( V::OK, V::check( '0', $stored, self::SECRET, self::NOW, self::KEY ) );
		// After use the service sets the flag to 1 and deletes the token.
		$this->assertSame( V::VERIFIED, V::check( '1', '', self::SECRET, self::NOW, self::KEY ) );
		// A reused link on an account still marked unverified (token gone) is refused.
		$this->assertSame( V::INVALID, V::check( '0', '', self::SECRET, self::NOW, self::KEY ) );
	}

	public function test_a_wrong_or_replaced_secret_is_refused(): void {
		$stored = V::record( self::SECRET, self::NOW, self::KEY );
		$this->assertSame( V::INVALID, V::check( '0', $stored, strrev( self::SECRET ), self::NOW, self::KEY ) );
		$this->assertSame( V::INVALID, V::check( '0', $stored, self::SECRET, self::NOW, 'another-key' ) );
		$this->assertSame( V::INVALID, V::check( '0', $stored, '', self::NOW, self::KEY ) );
	}

	public function test_parse_reads_user_and_secret_and_refuses_junk(): void {
		$this->assertSame( array( 42, self::SECRET ), V::parse( '42.' . self::SECRET ) );
		$this->assertSame( array( 0, '' ), V::parse( '0.' . self::SECRET ) );
		$this->assertSame( array( 0, '' ), V::parse( '42.short' ) );
		$this->assertSame( array( 0, '' ), V::parse( '42.' . self::SECRET . '<script>' ) );
		$this->assertSame( array( 0, '' ), V::parse( '' ) );
	}

	public function test_every_result_has_words(): void {
		foreach ( array( V::OK, V::EXPIRED, V::INVALID, V::VERIFIED ) as $result ) {
			$this->assertNotSame( '', V::message( $result ) );
		}
		$this->assertStringContainsString( '24 hours', V::message( V::EXPIRED ) );
	}

	public function test_unverified_accounts_cannot_check_out(): void {
		$kit = new TestKit();
		$this->assertSame(
			array( CheckoutCheck::UNVERIFIED ),
			CheckoutCheck::errors( $kit->engine, 7, CheckoutCheckTest::lines( array( 'D6' ) ), '2026-11-30', '9123456789', '600002', '22 Temple Road', false )
		);
		$this->assertSame(
			array(),
			CheckoutCheck::errors( $kit->engine, 7, CheckoutCheckTest::lines( array( 'D6' ) ), '2026-11-30', '9123456789', '600002', '22 Temple Road', true )
		);
	}
}
