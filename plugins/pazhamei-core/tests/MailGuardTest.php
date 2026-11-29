<?php
/**
 * Tests for the global email guard: no test email reaches a real customer.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Emails\MailGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Non-production: everything goes to the admin, with the original in the subject.
 */
final class MailGuardTest extends TestCase {

	private const ADMIN = 'owner@pazhamei.example';

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function environments(): array {
		return array(
			'local'       => array( 'local' ),
			'development' => array( 'development' ),
			'staging'     => array( 'staging' ),
		);
	}

	#[DataProvider( 'environments' )]
	public function test_a_customer_email_is_redirected_to_the_admin(string $environment): void {
		$args = MailGuard::rewrite( array( 'to' => 'anjali@example.com', 'subject' => 'Your pack starts Monday', 'message' => 'x', 'headers' => '' ), $environment, self::ADMIN );

		$this->assertSame( array( self::ADMIN ), $args['to'] );
		$this->assertSame( '[TEST → anjali@example.com] Your pack starts Monday', $args['subject'] );
	}

	public function test_a_wordpress_password_reset_is_redirected_too(): void {
		// WordPress sends this with wp_mail( $user_email, '[Site] Password Reset', ... ).
		$args = MailGuard::rewrite( array( 'to' => 'meena.r@example.test', 'subject' => '[Pazhamei] Password Reset', 'message' => 'Reset link', 'headers' => '' ), 'local', self::ADMIN );

		$this->assertSame( array( self::ADMIN ), $args['to'] );
		$this->assertStringStartsWith( '[TEST → meena.r@example.test]', $args['subject'] );
	}

	public function test_a_woocommerce_email_with_a_display_name_is_redirected(): void {
		$args = MailGuard::rewrite( array( 'to' => array( 'Ravi K <ravi.k@example.test>' ), 'subject' => 'Your order', 'message' => 'x', 'headers' => array( 'Content-Type: text/html' ) ), 'staging', self::ADMIN );

		$this->assertSame( array( self::ADMIN ), $args['to'] );
		$this->assertStringContainsString( 'ravi.k@example.test', $args['subject'] );
		$this->assertSame( array( 'Content-Type: text/html' ), $args['headers'], 'Other headers are kept' );
	}

	public function test_mail_to_the_admin_is_left_alone(): void {
		$original = array( 'to' => self::ADMIN, 'subject' => 'New enquiry', 'message' => 'x', 'headers' => '' );
		$args     = MailGuard::rewrite( $original, 'local', self::ADMIN );

		$this->assertSame( self::ADMIN, $args['to'] );
		$this->assertSame( 'New enquiry', $args['subject'], 'No [TEST] prefix on the admin\'s own mail' );
	}

	public function test_the_admin_address_matches_ignoring_case(): void {
		$args = MailGuard::rewrite( array( 'to' => 'OWNER@Pazhamei.example', 'subject' => 'S', 'message' => 'x', 'headers' => '' ), 'local', self::ADMIN );
		$this->assertSame( 'S', $args['subject'] );
	}

	public function test_cc_and_bcc_never_get_through(): void {
		$args = MailGuard::rewrite(
			array(
				'to'      => self::ADMIN,
				'subject' => 'Copy test',
				'message' => 'x',
				'headers' => array( 'Cc: friend@example.com', 'Bcc: spy@example.com', 'Reply-To: kitchen@pazhamei.example' ),
			),
			'local',
			self::ADMIN
		);

		$this->assertSame( array( 'Reply-To: kitchen@pazhamei.example' ), $args['headers'] );
		$this->assertSame( array( self::ADMIN ), $args['to'] );
		$this->assertStringContainsString( 'friend@example.com', $args['subject'] );
		$this->assertStringContainsString( 'spy@example.com', $args['subject'] );
	}

	public function test_several_recipients_are_all_listed_once(): void {
		$args = MailGuard::rewrite( array( 'to' => 'a@example.com, b@example.com, A@example.com', 'subject' => 'Hi', 'message' => 'x', 'headers' => '' ), 'local', self::ADMIN );

		$this->assertSame( array( self::ADMIN ), $args['to'] );
		$this->assertSame( '[TEST → a@example.com, b@example.com] Hi', $args['subject'] );
	}

	public function test_production_is_untouched(): void {
		$original = array( 'to' => 'anjali@example.com', 'subject' => 'Real email', 'message' => 'x', 'headers' => array( 'Cc: a@example.com' ) );
		$this->assertSame( $original, MailGuard::rewrite( $original, 'production', self::ADMIN ) );
	}
}
