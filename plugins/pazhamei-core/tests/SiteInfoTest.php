<?php
/**
 * Tests for the contact and sharing settings (feedback fixes, 10 Dec 2026):
 * SiteInfo fallbacks, SiteText filling, Sender's Reply-To, diet marks,
 * the testimonials guard and the footer migration.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\SiteInfo;
use Pazhamei\Emails\Sender;
use Pazhamei\Install\FooterMigration;
use Pazhamei\Storefront\Icons;
use Pazhamei\Storefront\SiteText;
use Pazhamei\Storefront\Testimonials;
use PHPUnit\Framework\TestCase;

/**
 * One value for each contact detail, with safe fallbacks.
 */
final class SiteInfoTest extends TestCase {

	public function test_empty_settings_fall_back_to_the_defaults(): void {
		$info = SiteInfo::from( array() );
		$this->assertSame( 'by 11:30 AM', $info['delivery_window'] );
		$this->assertSame( 'support@pazhamei.com', $info['support_email'] );
		$this->assertSame( SiteInfo::DEFAULT_DESCRIPTION, $info['share_description'] );
		foreach ( array( 'phone', 'whatsapp', 'fssai', 'instagram_url', 'facebook_url' ) as $key ) {
			$this->assertSame( '', $info[ $key ], $key . ' is hidden when empty' );
		}
	}

	public function test_invalid_values_are_dropped(): void {
		$info = SiteInfo::from(
			array(
				'delivery_window' => '   ',
				'support_email'   => 'not-an-email',
				'phone'           => '12345',
				'instagram_url'   => 'javascript:alert(1)',
				'facebook_url'    => 'facebook.com/pazhamei',
				'fssai'           => '<b>x</b>',
			)
		);
		$this->assertSame( 'by 11:30 AM', $info['delivery_window'] );
		$this->assertSame( 'support@pazhamei.com', $info['support_email'] );
		$this->assertSame( '', $info['phone'] );
		$this->assertSame( '', $info['instagram_url'] );
		$this->assertSame( '', $info['facebook_url'] );
		$this->assertSame( '', $info['fssai'] );
	}

	public function test_valid_values_are_kept(): void {
		$info = SiteInfo::from(
			array(
				'delivery_window' => '12:15–1:15 pm',
				'support_email'   => ' Support@Pazhamei.com ',
				'phone'           => '+91 98409 72110',
				'instagram_url'   => 'https://instagram.com/pazhamei',
				'fssai'           => '12426999000123',
			)
		);
		$this->assertSame( '12:15–1:15 pm', $info['delivery_window'] );
		$this->assertSame( 'support@pazhamei.com', $info['support_email'] );
		$this->assertSame( '+91 98409 72110', $info['phone'] );
		$this->assertSame( 'https://instagram.com/pazhamei', $info['instagram_url'] );
		$this->assertSame( 'FSSAI Lic. No. 12426999000123', SiteInfo::fssai_line( $info['fssai'] ) );
	}

	public function test_phone_links(): void {
		$this->assertSame( 'tel:+919840972110', SiteInfo::tel_href( '98409 72110' ) );
		$this->assertSame( 'tel:+919840972110', SiteInfo::tel_href( '098409 72110' ) );
		$this->assertSame( 'tel:+919840972110', SiteInfo::tel_href( '+91-98409-72110' ) );
		$this->assertSame( '', SiteInfo::tel_href( '' ) );
		$this->assertStringStartsWith( 'https://wa.me/919840972110?text=', SiteInfo::whatsapp_href( '9840972110' ) );
		$this->assertSame( '', SiteInfo::whatsapp_href( '' ) );
	}

	public function test_site_text_fills_spans_and_links_and_removes_empty_links(): void {
		$values = array(
			'delivery_window' => '12:15–1:15 pm',
			'support_email'   => 'support@pazhamei.com',
			'phone'           => '',
			'whatsapp'        => '9840972110',
		);
		$html = '<p>Lunch <span data-pz="delivery_window">12:00–1:00 pm</span>.'
			. ' <a data-pz="support_email" href="mailto:old@pazhamei.in">old@pazhamei.in</a>'
			. ' <a data-pz="phone" href="tel:+910">Call</a>'
			. ' <a data-pz="whatsapp" href="https://wa.me/1">WhatsApp</a></p>';
		$out  = SiteText::fill( $html, $values );

		$this->assertStringContainsString( '>12:15–1:15 pm</span>', $out );
		$this->assertStringContainsString( 'href="mailto:support@pazhamei.com">support@pazhamei.com</a>', $out );
		$this->assertStringNotContainsString( 'pazhamei.in', $out );
		$this->assertStringNotContainsString( 'tel:', $out, 'Empty phone: the link is removed' );
		$this->assertStringContainsString( 'https://wa.me/919840972110', $out );
		$this->assertStringContainsString( '>WhatsApp</a>', $out, 'WhatsApp link keeps its words' );
	}

	public function test_removed_link_leaves_no_stray_separator(): void {
		$row = '<td><a data-pz="phone" href="tel:+910">+91 0</a> · <a data-pz="whatsapp" href="https://wa.me/1">WhatsApp</a><br>Monday to Saturday</td>';

		$no_phone = SiteText::fill( $row, array( 'phone' => '', 'whatsapp' => '9840972110' ) );
		$this->assertStringNotContainsString( '·', $no_phone );
		$this->assertMatchesRegularExpression( '#^<td><a\s+data-pz="whatsapp"#', $no_phone );

		$no_whatsapp = SiteText::fill( $row, array( 'phone' => '9840972110', 'whatsapp' => '' ) );
		$this->assertStringNotContainsString( '·', $no_whatsapp );
		$this->assertStringContainsString( '</a><br>Monday', $no_whatsapp );

		$neither = SiteText::fill( $row, array( 'phone' => '', 'whatsapp' => '' ) );
		$this->assertSame( '<td>Monday to Saturday</td>', $neither );

		$both = SiteText::fill( $row, array( 'phone' => '9840972110', 'whatsapp' => '9840972110' ) );
		$this->assertStringContainsString( '</a> · <a', $both, 'Both set: the separator stays' );
	}

	public function test_separators_inside_text_are_kept(): void {
		$html = '<p>Lunch delivery · Mon–Sat <a data-pz="phone" href="tel:1">x</a></p>';
		$this->assertSame( '<p>Lunch delivery · Mon–Sat </p>', SiteText::fill( $html, array( 'phone' => '' ) ) );
	}

	public function test_site_text_escapes_values(): void {
		$out = SiteText::fill( '<span data-pz="delivery_window">x</span>', array( 'delivery_window' => '<b>noon</b>' ) );
		$this->assertStringNotContainsString( '<b>', $out );
	}

	public function test_reply_to_is_added_only_when_missing(): void {
		$this->assertSame( array( 'Reply-To: Pazhamei <support@pazhamei.com>' ), Sender::with_reply_to( array(), 'Pazhamei <support@pazhamei.com>' ) );
		$this->assertSame( "Content-Type: text/html\r\nReply-To: P <s@x.com>\r\n", Sender::with_reply_to( 'Content-Type: text/html', 'P <s@x.com>' ) );
		$mine = array( 'reply-to: Owner <o@x.com>' );
		$this->assertSame( $mine, Sender::with_reply_to( $mine, 'P <s@x.com>' ) );
	}

	public function test_diet_marks(): void {
		$this->assertStringContainsString( Icons::VEG, Icons::diet_mark( 'VEG' ) );
		$this->assertStringNotContainsString( Icons::NONVEG, Icons::diet_mark( 'VEG' ) );
		$this->assertStringContainsString( Icons::NONVEG, Icons::diet_mark( 'non-veg' ) );
		$mixed = Icons::diet_mark( 'MIXED', 16, true );
		$this->assertSame( 2, substr_count( $mixed, '<svg' ) );
		$this->assertStringContainsString( 'screen-reader-text', $mixed );
		$this->assertSame( '', Icons::diet_mark( 'vegan' ) );
	}

	public function test_testimonials_hide_while_placeholder_text_remains(): void {
		$this->assertFalse( Testimonials::visible( 'pz-testimonials', '<p>[EDIT: a real quote]</p>' ) );
		$this->assertTrue( Testimonials::visible( 'pz-testimonials', '<p>Lovely food.</p>' ) );
		$this->assertTrue( Testimonials::visible( 'pz-other', '<p>[EDIT: not a testimonial]</p>' ) );
		$older = '<h2>Words from our table</h2><figure class="is-style-pz-testimonial">[EDIT]</figure>';
		$this->assertFalse( Testimonials::visible( '', $older ), 'Older copy without the class' );
		$this->assertTrue( Testimonials::visible( '', '<h2>A</h2><h2>B</h2>' . $older ), 'A whole page is never hidden' );
	}

	public function test_footer_migration_replaces_only_our_old_text(): void {
		$old = "<p>Guindy, Chennai<br>Lunch delivery · Mon–Sat, noon–1 pm</p>\n<!-- wp:paragraph -->\n<p>Phone: <a href=\"tel:+919840972110\">+91 98409 72110</a><br>Email: <a href=\"mailto:care@pazhameifuelmeals.in\">support@pazhamei.in</a></p>\n<!-- /wp:paragraph -->\n<p>Owner text</p>";
		$new = FooterMigration::update( $old );
		$this->assertStringContainsString( FooterMigration::NEW_DELIVERY, $new );
		$this->assertStringContainsString( 'wp:pz/site-contact {"part":"contact"}', $new );
		$this->assertStringContainsString( '<p>Owner text</p>', $new );
		$this->assertSame( array(), FooterMigration::leftovers( $new ) );
		$this->assertSame( $new, FooterMigration::update( $new ), 'Safe to rerun' );

		$edited = '<p>Mail us: care@pazhameifuelmeals.in</p>';
		$this->assertSame( $edited, FooterMigration::update( $edited ) );
		$this->assertSame( array( 'pazhameifuelmeals' ), FooterMigration::leftovers( $edited ) );
	}

	public function test_footer_migration_swaps_the_text_wordmark_for_the_full_logo(): void {
		$old = FooterMigration::OLD_WORDMARK . "\n\n<!-- wp:paragraph -->\n<p>Owner text</p>\n<!-- /wp:paragraph -->";
		$new = FooterMigration::update( $old );
		$this->assertStringStartsWith( FooterMigration::FOOTER_LOGO, $new );
		$this->assertStringNotContainsString( '>PAZHAMEI</p>', $new );
		$this->assertStringContainsString( '<p>Owner text</p>', $new );
		$this->assertSame( $new, FooterMigration::update( $new ), 'Safe to rerun' );

		// The theme's own footer already has the logo, so the migration leaves it alone.
		$theme_footer = (string) file_get_contents( dirname( __DIR__, 3 ) . '/themes/pazhamei-theme/parts/footer.html' );
		$this->assertStringContainsString( FooterMigration::FOOTER_LOGO, $theme_footer );
		$this->assertSame( $theme_footer, FooterMigration::update( $theme_footer ) );
	}
}
