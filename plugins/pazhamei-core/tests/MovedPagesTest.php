<?php
/**
 * Tests for MovedPages: /about-contact and /enquire redirect to /about-us (owner decision, design update).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Access\MovedPages;
use PHPUnit\Framework\TestCase;

/**
 * Redirect targets and link rewriting.
 */
final class MovedPagesTest extends TestCase {

	private const HOME = 'http://pazhamei.local';

	public function test_about_contact_goes_to_about_us(): void {
		$this->assertSame( '/about-us/', MovedPages::target( '/about-contact/' ) );
		$this->assertSame( '/about-us/', MovedPages::target( '/about-contact' ) );
	}

	public function test_enquire_goes_to_the_contact_section(): void {
		$this->assertSame( '/contact/#contact', MovedPages::target( '/enquire/' ) );
	}

	public function test_enquire_keeps_the_plan(): void {
		$this->assertSame( '/contact/?plan=6-day#contact', MovedPages::target( '/enquire/?plan=6-day' ) );
		$this->assertSame( '/contact/?plan=trial#contact', MovedPages::target( '/enquire?plan=trial' ) );
	}

	public function test_register_goes_to_the_register_tab_of_sign_in(): void {
		$this->assertSame( '/sign-in/?view=register', MovedPages::target( '/register/' ) );
		$this->assertSame( '/sign-in/?view=register', MovedPages::target( '/register' ) );
		$this->assertSame( '/sign-in/?view=register&utm_source=flyer', MovedPages::target( '/register/?utm_source=flyer' ) );
		$this->assertSame( '/shop-site/sign-in/?view=register', '/shop-site' . MovedPages::target( '/shop-site/register/', '/shop-site/' ) );
	}

	public function test_old_signed_in_plans_page_goes_to_the_plans_section_of_meals(): void {
		$this->assertSame( '/account/meals/#plans', MovedPages::target( '/account/plans/' ) );
		$this->assertSame( '/account/meals/#plans', MovedPages::target( '/account/plans' ) );
		$this->assertSame(
			'<a href="/account/meals/#plans">Buy</a>',
			MovedPages::rewrite_links( '<a href="/account/plans/">Buy</a>', self::HOME )
		);
	}
	public function test_old_register_links_are_rewritten(): void {
		$this->assertSame(
			'<a href="/sign-in/?view=register">Sign up</a> <a href="' . self::HOME . '/sign-in/?view=register">x</a>',
			MovedPages::rewrite_links( '<a href="/register/">Sign up</a> <a href="' . self::HOME . '/register">x</a>', self::HOME )
		);
	}

	public function test_other_pages_do_not_move(): void {
		foreach ( array( '/', '/about-us/', '/plans/', '/enquire-now/', '/enquire/extra/', '/faq/?enquire=1', '/account/meals/', '/sign-in/', '/sign-in/?view=register', '/register-now/' ) as $uri ) {
			$this->assertSame( '', MovedPages::target( $uri ), $uri );
		}
	}

	public function test_site_in_a_folder(): void {
		$this->assertSame( '/contact/#contact', MovedPages::target( '/shop-site/enquire/', '/shop-site/' ) );
		$this->assertSame( '', MovedPages::target( '/enquire/', '/shop-site/' ) );
	}

	public function test_rewrites_relative_links(): void {
		$html = '<a href="/enquire">Send</a> <a href="/enquire?plan=26-day">Enquire</a> <a href="/about-contact">Story</a>';

		$this->assertSame(
			'<a href="/contact/#contact">Send</a> <a href="/contact/?plan=26-day#contact">Enquire</a> <a href="/about-us/">Story</a>',
			MovedPages::rewrite_links( $html, self::HOME )
		);
	}

	public function test_rewrites_absolute_links_and_menu_urls(): void {
		$menu = '<!-- wp:navigation-link {"label":"ContactUs","url":"http://pazhamei.local/about-contact/","kind":"post-type"} /-->';

		$this->assertSame(
			'<!-- wp:navigation-link {"label":"ContactUs","url":"http://pazhamei.local/about-us/","kind":"post-type"} /-->',
			MovedPages::rewrite_links( $menu, self::HOME . '/' )
		);
		$this->assertSame(
			'<a href="http://pazhamei.local/contact/#contact">x</a>',
			MovedPages::rewrite_links( '<a href="http://pazhamei.local/enquire/">x</a>', self::HOME )
		);
	}

	public function test_leaves_other_links_alone(): void {
		$html = '<a href="/enquire-now">a</a> <a href="https://elsewhere.example/enquire">b</a> <a href="/plans">c</a> <p>/enquire in text</p>';

		$this->assertSame( $html, MovedPages::rewrite_links( $html, self::HOME ) );
	}

	public function test_only_our_earlier_default_storefront_menus_are_replaced(): void {
		$this->assertTrue( \Pazhamei\Install\MovedPagesMigration::storefront_menu_is_old( array( 'Home', 'The menu', 'Lunch plans', 'Our story', 'Contact' ) ) );
		$this->assertTrue( \Pazhamei\Install\MovedPagesMigration::storefront_menu_is_old( array( 'Home', 'Plans', 'About Us', 'FAQ' ) ) );
		$this->assertFalse( \Pazhamei\Install\MovedPagesMigration::storefront_menu_is_old( array( 'Home', 'Plans', 'Our story', 'Contact us' ) ), 'Already current' );
		$this->assertFalse( \Pazhamei\Install\MovedPagesMigration::storefront_menu_is_old( array( 'Home', 'Plans', 'Offers', 'Contact' ) ), 'Edited by hand' );
		$this->assertSame( array( 'Home', 'Plans', 'Our story', 'Contact us' ), array_keys( \Pazhamei\Install\PageList::menus()['storefront'] ) );
	}

}
