<?php
/**
 * Tests for the content pages (owner text, 17 Dec 2026): About Us, Contact, FAQ
 * and the four policies, and the settings they read.
 *
 * @package Pazhamei
 */

namespace {
	// Small stand-ins for the WordPress functions the page text uses (WordPress is not loaded in tests).
	if ( ! function_exists( 'wp_kses_post' ) ) {
		function wp_kses_post( $html ) {
			return $html;
		}
	}
	if ( ! function_exists( 'esc_html' ) ) {
		function esc_html( $text ) {
			return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
		}
	}
	if ( ! function_exists( 'esc_attr' ) ) {
		function esc_attr( $text ) {
			return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
		}
	}
	if ( ! function_exists( 'pz_theme_image_block' ) ) {
		function pz_theme_image_block( $key, $class_name = '' ) {
			return '<!-- wp:image --><figure class="wp-block-image"><img alt=""/></figure><!-- /wp:image -->';
		}
	}
}

namespace Pazhamei\Tests {

	use Pazhamei\Access\MovedPages;
	use Pazhamei\Domain\EnquiryLink;
	use Pazhamei\Domain\SiteInfo;
	use Pazhamei\Install\PolicyContent;
	use Pazhamei\Storefront\SiteText;
	use PHPUnit\Framework\TestCase;

	/**
	 * Owner text pages and their settings.
	 */
	final class ContentPagesTest extends TestCase {

		/** The six owner-text pages' sources plus the Contact page. */
		private static function sources(): array {
			$theme = dirname( __DIR__, 3 ) . '/themes/pazhamei-theme/patterns/';
			$out   = array();
			foreach ( array( 'terms', 'privacy-policy', 'refund-policy', 'delivery-policy' ) as $path ) {
				$out[ $path ] = (string) PolicyContent::for_path( $path );
			}
			foreach ( array( 'page-about-hero', 'page-about-story', 'page-about-philosophy', 'page-about-note', 'page-faq', 'page-contact' ) as $file ) {
				ob_start();
				include $theme . $file . '.php';
				$out[ $file ] = (string) ob_get_clean();
			}
			return $out;
		}

		public function test_no_placeholders_drafts_or_guindy_left(): void {
			foreach ( self::sources() as $name => $html ) {
				foreach ( array( '[EDIT', '[REPLACE', 'DRAFT', 'Guindy', 'pazhameifuelmeals', 'pazhamei.in', 'GSTIN' ) as $bad ) {
					$this->assertStringNotContainsString( $bad, $html, "{$name} still has {$bad}" );
				}
			}
		}

		public function test_support_details_always_come_from_settings(): void {
			foreach ( self::sources() as $name => $html ) {
				// Every visible number and support address sits inside a data-pz link.
				$plain = preg_replace( '#<a\b[^>]*data-pz="[a-z_]+"[^>]*>.*?</a>#s', '', $html );
				$plain = preg_replace( '#\b(href|lang)="[^"]*"#', '', (string) $plain );
				$this->assertStringNotContainsString( '9884210108', (string) $plain, "{$name}: typed phone" );
				$this->assertStringNotContainsString( 'support@pazhamei.com', (string) $plain, "{$name}: typed email" );
			}
		}

		public function test_skip_and_pause_sentences_follow_the_cutoff_setting(): void {
			$all = self::sources();
			$this->assertStringContainsString( 'from your PAZHAMEI account until <span data-pz="cutoff_time">8:00 PM</span> on the previous day', $all['terms'] );
			$this->assertStringContainsString( 'You can skip or pause a scheduled meal from your account until <span data-pz="cutoff_time">8:00 PM</span> on the previous day. Skipped and paused days are added to the end of your plan. A skip or pause request is not the same', $all['refund-policy'] );
			$this->assertStringContainsString( 'You can skip or pause a delivery from your account until <span data-pz="cutoff_time">8:00 PM</span> on the previous day.', $all['delivery-policy'] );
			$this->assertStringContainsString( 'You can undo a skip until the cut-off. A pause ends on the date you choose, or lasts until you resume it if you don’t choose one.', $all['page-faq'] );
			foreach ( $all as $name => $html ) {
				$this->assertStringNotContainsString( 'before 8:00 PM', $html, "{$name}: old typed cut-off" );
				$this->assertStringNotContainsString( 'effective only after confirmation', $html, $name );
			}
		}

		public function test_legal_entity_grievance_and_providers(): void {
			$all = self::sources();
			foreach ( array( 'terms', 'privacy-policy' ) as $path ) {
				$this->assertStringContainsString( 'pazhamei.com is operated by PAZHAMEI PRIVATE LIMITED, a private limited company with its registered office at Flat No. 2, Plot No. 1051, I Block, 35th Street, Anna Nagar, Chennai 600040.', $all[ $path ] );
				$this->assertStringContainsString( 'pz-if-grievance', $all[ $path ], "{$path}: grievance section only when set" );
			}
			$this->assertStringContainsString( 'Razorpay', $all['privacy-policy'] );
			$this->assertStringContainsString( 'WordPress.com (Automattic)', $all['privacy-policy'] );
			$this->assertStringContainsString( '(Titan)', $all['privacy-policy'] );
			$this->assertStringContainsString( 'How long we keep information', $all['privacy-policy'] );
			$this->assertStringContainsString( 'If you tell us about allergies or dietary needs', $all['privacy-policy'] );
		}

		public function test_tamil_name_kept_and_policy_links(): void {
			$all = self::sources();
			$this->assertStringContainsString( '>பழமெய்<', $all['page-about-story'] );
			foreach ( array( '/terms/', '/privacy-policy/', '/refund-policy/', '/delivery-policy/' ) as $link ) {
				$this->assertStringContainsString( 'href="' . $link . '"', $all['page-faq'] );
			}
			$this->assertStringContainsString( 'Do your foods contain allergens?', $all['page-faq'] );
			$this->assertStringContainsString( 'id="contact"', $all['page-contact'] );
			$this->assertStringContainsString( 'wp:pz/enquiry-form', $all['page-contact'] );
		}

		public function test_whatsapp_takes_a_number_or_a_chat_link(): void {
			$link = 'https://wa.me/message/G6LLF2WR5MEIC1';
			$info = SiteInfo::from( array( 'whatsapp' => $link ) );
			$this->assertSame( $link, $info['whatsapp'] );
			$this->assertSame( $link, SiteInfo::whatsapp_href( $link ) );
			$this->assertSame( 'Chat with PAZHAMEI', SiteInfo::whatsapp_label( $link ) );

			$this->assertSame( '98842 10108', SiteInfo::from( array( 'whatsapp' => '98842 10108' ) )['whatsapp'] );
			$this->assertStringStartsWith( 'https://wa.me/919884210108?text=', SiteInfo::whatsapp_href( '98842 10108' ) );
		}

		public function test_whatsapp_links_carry_the_message_setting(): void {
			// The owner's number with the country code, and the default message.
			$info = SiteInfo::from( array( 'whatsapp' => '919884210108' ) );
			$this->assertSame( '919884210108', $info['whatsapp'] );
			$this->assertSame( "Hi Pazhamei, I'd like to know more about your plans.", $info['whatsapp_message'], 'Empty setting = the default message' );
			$this->assertSame(
				'https://wa.me/919884210108?text=Hi%20Pazhamei%2C%20I%27d%20like%20to%20know%20more%20about%20your%20plans.',
				SiteInfo::whatsapp_href( $info['whatsapp'], $info['whatsapp_message'] )
			);
			$this->assertSame( 'Chat with PAZHAMEI', SiteInfo::whatsapp_label( $info['whatsapp'] ), 'A number also shows "Chat with PAZHAMEI"' );

			// The owner's own message, URL-encoded (Tamil and & included).
			$own = SiteInfo::from( array( 'whatsapp' => '919884210108', 'whatsapp_message' => 'வணக்கம் & hello' ) );
			$this->assertSame( 'https://wa.me/919884210108?text=' . rawurlencode( 'வணக்கம் & hello' ), SiteInfo::whatsapp_href( $own['whatsapp'], $own['whatsapp_message'] ) );
			$this->assertSame( SiteInfo::WHATSAPP_MESSAGE, SiteInfo::from( array( 'whatsapp_message' => '<b>x</b>' ) )['whatsapp_message'], 'Unsafe text falls back to the default' );
			$this->assertSame( '', SiteInfo::whatsapp_label( '' ) );

			foreach ( array( 'http://wa.me/x', 'https://evil.example/wa.me', 'javascript:alert(1)' ) as $bad ) {
				$this->assertSame( '', SiteInfo::from( array( 'whatsapp' => $bad ) )['whatsapp'], $bad );
			}
		}

		public function test_cutoff_label_hours_maps_and_grievance(): void {
			$this->assertSame( '8:00 PM', SiteInfo::cutoff_label( '20:00' ) );
			$this->assertSame( '7:30 PM', SiteInfo::cutoff_label( '19:30' ) );
			$this->assertSame( '12:00 PM', SiteInfo::cutoff_label( '12:00' ) );
			$this->assertSame( '8:00 PM', SiteInfo::cutoff_label( 'nonsense' ) );

			$info = SiteInfo::from( array( 'support_hours' => '8:00 AM to 6:00 PM', 'maps_url' => 'https://maps.app.goo.gl/abc' ) );
			$this->assertSame( '8:00 AM to 6:00 PM', $info['support_hours'] );
			$this->assertSame( 'https://maps.app.goo.gl/abc', $info['maps_url'] );
			$this->assertSame( '', SiteInfo::from( array( 'maps_url' => 'maps.google.com' ) )['maps_url'] );
			$this->assertSame( '', SiteInfo::from( array( 'support_hours' => '<b>9</b>' ) )['support_hours'] );

			$two = SiteInfo::from( array( 'grievance_name' => 'A Person', 'grievance_email' => 'g@pazhamei.com' ) );
			$this->assertFalse( SiteInfo::has_grievance_officer( $two ), 'Needs all three' );
			$all = SiteInfo::from( array( 'grievance_name' => 'A Person', 'grievance_designation' => 'Director', 'grievance_email' => 'g@pazhamei.com' ) );
			$this->assertTrue( SiteInfo::has_grievance_officer( $all ) );
			$this->assertFalse( SiteInfo::has_grievance_officer( SiteInfo::from( array( 'grievance_name' => 'A', 'grievance_designation' => 'B', 'grievance_email' => 'not-an-email' ) ) ) );
		}

		public function test_optional_words_go_with_an_empty_setting(): void {
			$html = '<p>Contact <a data-pz="support_email" href="mailto:x">x</a><span data-pz-if="phone"> or <a data-pz="phone" href="tel:1">1</a></span>.</p>';
			$this->assertSame(
				'<p>Contact <a data-pz="support_email" href="mailto:support@pazhamei.com">support@pazhamei.com</a>.</p>',
				SiteText::fill( $html, array( 'support_email' => 'support@pazhamei.com', 'phone' => '' ) )
			);
			$this->assertStringContainsString(
				' or <a data-pz="phone" href="tel:+919884210108">9884210108</a></span>.',
				SiteText::fill( $html, array( 'support_email' => 'support@pazhamei.com', 'phone' => '9884210108' ) )
			);

			$nested = '<p>A<span data-pz-if="support_hours"><br>Hours: <span data-pz="support_hours">x</span></span></p>';
			$this->assertSame( '<p>A</p>', SiteText::fill( $nested, array( 'support_hours' => '' ) ) );
			$this->assertSame( '<p>A<span data-pz-if="support_hours"><br>Hours: <span data-pz="support_hours">8 to 6</span></span></p>', SiteText::fill( $nested, array( 'support_hours' => '8 to 6' ) ) );
		}

		public function test_maps_link_keeps_its_words_and_hides_when_empty(): void {
			$html = '<p>Office<span data-pz-if="maps_url"><br><a data-pz="maps_url" href="#">Google Maps location</a></span></p>';
			$this->assertSame( '<p>Office</p>', SiteText::fill( $html, array( 'maps_url' => '' ) ) );
			$this->assertSame(
				'<p>Office<span data-pz-if="maps_url"><br><a data-pz="maps_url" href="https://maps.app.goo.gl/abc">Google Maps location</a></span></p>',
				SiteText::fill( $html, array( 'maps_url' => 'https://maps.app.goo.gl/abc' ) )
			);
		}

		public function test_cutoff_span_shows_the_setting(): void {
			$this->assertSame( 'until <span data-pz="cutoff_time">7:30 PM</span>', SiteText::fill( 'until <span data-pz="cutoff_time">8:00 PM</span>', array( 'cutoff_time' => '7:30 PM' ) ) );
		}

		public function test_blocks_with_an_empty_setting_are_left_out(): void {
			$this->assertFalse( SiteText::block_shown( 'pz-if-grievance', array( 'grievance' => '' ) ) );
			$this->assertTrue( SiteText::block_shown( 'pz-if-grievance', array( 'grievance' => '1' ) ) );
			$this->assertFalse( SiteText::block_shown( 'pz-contact-row pz-if-phone', array( 'phone' => '' ) ) );
			$this->assertTrue( SiteText::block_shown( 'pz-contact-row', array() ), 'No marker: always shown' );
			$this->assertTrue( SiteText::block_shown( 'pz-if-phonebook-x', array( 'phone' => '' ) ), 'Only the whole class name counts' );
		}

		public function test_old_about_us_enquiry_links_go_to_contact(): void {
			$this->assertSame( '/contact/?plan=6-day#contact', MovedPages::target( '/about-us/?plan=6-day' ) );
			$this->assertSame( '', MovedPages::target( '/about-us/' ), 'Our story stays where it is' );
			$this->assertSame( '/contact/#contact', MovedPages::target( '/enquire/' ) );
			$this->assertSame(
				'<a href="/contact/?plan=trial#contact">E</a> <a href="/about-us/">Our story</a>',
				MovedPages::rewrite_links( '<a href="/about-us/?plan=trial#contact">E</a> <a href="/about-us/">Our story</a>', 'http://pazhamei.local' )
			);
		}

		public function test_contact_menu_link_opens_the_page_not_the_popup(): void {
			$this->assertFalse( EnquiryLink::from_href( '/contact/' )['opens'] );
			$this->assertSame( array( 'opens' => true, 'plan' => '26-day' ), EnquiryLink::from_href( '/contact/?plan=26-day#contact' ) );
			$this->assertSame( array( 'opens' => true, 'plan' => '' ), EnquiryLink::from_href( '/about-us/#contact' ), 'Old links still open it' );
		}
	}
}
