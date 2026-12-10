<?php
/**
 * Tests for the email content and HTML: name, dates, one button, contact details,
 * brand colours, safe escaping and a mobile-friendly layout.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Emails\Messages;
use Pazhamei\Emails\Template;
use PHPUnit\Framework\TestCase;

/**
 * Every email is plain, short and complete.
 */
final class EmailTemplateTest extends TestCase {

	/**
	 * @return array<string, mixed>
	 */
	private static function data(): array {
		return array(
			'name'           => 'Anjali',
			'plan'           => 'The Weekly Table (6-day plan)',
			'plan_label'     => '6-day plan',
			'meal_type'      => 'Vegetarian',
			'start'          => 'Mon 30 Nov 2026',
			'end'            => 'Sat 5 Dec 2026',
			'dates'          => array( 'Mon 30 Nov 2026', 'Tue 1 Dec 2026' ),
			'kind'           => 'skip',
			'date'           => 'Wed 2 Dec 2026',
			'lock_time'      => '8:00 PM',
			'meals_left'     => 2,
			'holiday_date'   => 'Wed 2 Dec 2026',
			'holiday_label'  => 'Karthigai Deepam',
			'days'           => 14,
			'ticket_subject' => 'Late delivery',
			'reply'          => 'Sorry, we will check.',
			'total'          => 12,
			'counts'         => array( 'Vegetarian: 7', 'Non-vegetarian: 5' ),
			'alerts'         => array( 'Anjali: Peanut (severe)' ),
			'dashboard_url'  => 'https://pazhamei.example/account/dashboard/',
			'plans_url'      => 'https://pazhamei.example/account/plans/',
			'support_url'    => 'https://pazhamei.example/account/support/',
			'orders_url'     => 'https://pazhamei.example/wp-admin/admin.php?page=pazhamei-exports',
			'site_url'       => 'https://pazhamei.example/plans/',
			'verify_url'     => 'https://pazhamei.example/sign-in/?pz_verify=7.abc',
		);
	}

	public function test_every_email_has_a_subject_a_heading_and_a_button(): void {
		foreach ( Messages::catalogue() as $key => $spec ) {
			$data   = self::data();
			$tokens = Messages::tokens( $key, $data );
			$body   = Messages::body( $key, $data );

			$this->assertNotSame( '', Messages::fill( $spec['subject'], $tokens ), $key . ' subject' );
			$this->assertNotSame( '', Messages::fill( $spec['heading'], $tokens ), $key . ' heading' );
			$this->assertStringNotContainsString( '{', Messages::fill( $spec['subject'], $tokens ), $key . ': a token was left unfilled' );
			$this->assertNotEmpty( $body['paragraphs'], $key . ' has text' );
			$this->assertStringStartsWith( 'https://', $body['button_url'], $key . ' has one clear button' );
			$this->assertNotSame( '', $body['button_label'], $key );
		}
	}

	public function test_the_activation_email_lists_every_date_and_the_change_email_the_new_end_date(): void {
		$activated = Messages::body( 'pack_activated', self::data() );
		$this->assertSame( array( 'Mon 30 Nov 2026', 'Tue 1 Dec 2026' ), $activated['lines'] );
		$this->assertStringContainsString( 'Sat 5 Dec 2026', $activated['paragraphs'][0] );

		$change = Messages::body( 'change_confirmed', self::data() );
		$this->assertStringContainsString( 'Wed 2 Dec 2026', $change['paragraphs'][0] );
		$this->assertStringContainsString( 'ends on Sat 5 Dec 2026', $change['paragraphs'][1] );
	}

	public function test_the_html_has_the_name_one_button_contact_details_and_brand_colours(): void {
		$body = Messages::body( 'pack_activated', self::data() );
		$html = Template::render( 'Your lunches are booked', 'Anjali', $body );

		$this->assertStringContainsString( 'Vanakkam, Anjali!', $html );
		$this->assertSame( 1, substr_count( $html, 'Open my dashboard' ), 'One clear button' );
		$this->assertStringContainsString( 'support@pazhamei.com', $html, 'Default support email' );
		$this->assertStringNotContainsString( 'Call us on', $html, 'No phone line while the phone setting is empty' );

		Messages::set_contact( '+91 98409 72110', 'kitchen@pazhamei.com', '12:15–1:15 pm' );
		$html = Template::render( 'Your lunches are booked', 'Anjali', Messages::body( 'pack_activated', self::data() ) );
		$this->assertStringContainsString( 'Call us on +91 98409 72110', $html );
		$this->assertStringContainsString( 'mailto:kitchen@pazhamei.com', $html );
		$this->assertStringContainsString( 'Delivery window: 12:15–1:15 pm', $html );
		Messages::set_contact( '', '', '' ); // Back to the defaults for the other tests.
		$this->assertStringContainsString( Template::OXBLOOD, $html );
		$this->assertStringContainsString( Template::CREAM, $html );
		$this->assertStringContainsString( Template::GOLD, $html );
		$this->assertStringContainsString( 'Mon 30 Nov 2026', $html );
	}

	public function test_the_html_is_mobile_friendly_and_self_contained(): void {
		$html = Template::render( 'Hi', 'Anjali', Messages::body( 'reminder_tomorrow', self::data() ) );

		$this->assertStringContainsString( 'name="viewport"', $html );
		$this->assertStringContainsString( 'max-width:560px', $html, 'One narrow column' );
		$this->assertStringContainsString( 'font-size:16px', $html );
		$this->assertStringNotContainsString( '<link', $html, 'No external stylesheet' );
		$this->assertStringNotContainsString( 'http://', str_replace( 'https://', '', $html ), 'No plain http assets' );
	}

	public function test_customer_text_is_escaped(): void {
		$data         = self::data();
		$data['name'] = '<script>alert(1)</script>';
		$data['reply'] = '<img src=x onerror=alert(1)>';
		$html = Template::render( '<b>Hi</b>', $data['name'], Messages::body( 'ticket_reply', $data ) );

		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringNotContainsString( '<img src=x', $html );
		$this->assertStringContainsString( '&lt;script&gt;', $html );
	}

	public function test_the_kitchen_summary_lists_counts_and_alerts(): void {
		$body = Messages::body( 'kitchen_summary', self::data() );
		$this->assertSame( array( 'Vegetarian: 7', 'Non-vegetarian: 5' ), $body['lines'] );
		$this->assertContains( 'Allergies and special instructions:', $body['paragraphs'] );
		$this->assertContains( '⚠ Anjali: Peanut (severe)', $body['paragraphs'] );

		$none = self::data();
		$none['alerts'] = array();
		$this->assertContains( 'No allergies or special instructions.', Messages::body( 'kitchen_summary', $none )['paragraphs'] );
	}
}
