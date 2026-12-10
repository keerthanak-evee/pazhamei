<?php
/**
 * Tests for the Enquire popup links and the pincode checker (feedback fixes, 10 Dec 2026).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\EnquiryLink;
use Pazhamei\Domain\Pincodes;
use Pazhamei\Domain\Registration;
use PHPUnit\Framework\TestCase;

/**
 * Enquire buttons open the popup with the plan pre-selected; served pincodes gate sign-up.
 */
final class EnquiryPopupTest extends TestCase {

	public function test_plan_card_buttons_open_the_popup_with_their_plan(): void {
		$this->assertSame( array( 'opens' => true, 'plan' => '6-day' ), EnquiryLink::from_href( '/about-us/?plan=6-day#contact' ) );
		$this->assertSame( array( 'opens' => true, 'plan' => 'trial' ), EnquiryLink::from_href( 'https://pazhamei.com/about-us/?plan=trial#contact', 'https://pazhamei.com' ) );
		$this->assertSame( array( 'opens' => true, 'plan' => '26-day' ), EnquiryLink::from_href( '/about-us/?plan=26-day&amp;x=1#contact' ) );
	}

	public function test_talk_to_the_kitchen_opens_it_without_a_plan(): void {
		$this->assertSame( array( 'opens' => true, 'plan' => '' ), EnquiryLink::from_href( '/about-us/#contact' ) );
		$this->assertSame( array( 'opens' => true, 'plan' => '' ), EnquiryLink::from_href( '/enquire/' ), 'Old address' );
	}

	public function test_other_links_do_not_open_it(): void {
		$this->assertFalse( EnquiryLink::from_href( '/about-us/' )['opens'] );
		$this->assertFalse( EnquiryLink::from_href( '/plans/#contact' )['opens'] );
		$this->assertFalse( EnquiryLink::from_href( 'https://elsewhere.example/about-us/#contact', 'https://pazhamei.com' )['opens'] );
	}

	public function test_query_arg_plan_is_checked(): void {
		$this->assertSame( 'trial', EnquiryLink::plan( 'trial' ) );
		$this->assertSame( '6-day', EnquiryLink::plan( ' 6-DAY ' ) );
		$this->assertSame( '', EnquiryLink::plan( '<script>' ) );
		$this->assertSame( '', EnquiryLink::plan( array( 'trial' ) ) );
		$this->assertSame( '', EnquiryLink::plan( null ) );
	}

	public function test_no_javascript_fallback_goes_to_the_about_us_form(): void {
		$this->assertSame( '/about-us/?plan=26-day#contact', EnquiryLink::fallback( '26-day' ) );
		$this->assertSame( '/about-us/#contact', EnquiryLink::fallback( '' ) );
		$this->assertSame( '/about-us/#contact', EnquiryLink::fallback( 'bogus' ) );
	}

	public function test_pincode_checker(): void {
		$served = array( '600032', ' 600097' );
		$this->assertSame( Pincodes::CHECK_SERVED, Pincodes::check( '600032', $served ) );
		$this->assertSame( Pincodes::CHECK_SERVED, Pincodes::check( ' 600097 ', $served ) );
		$this->assertSame( Pincodes::CHECK_NOT_SERVED, Pincodes::check( '600001', $served ) );
		$this->assertSame( Pincodes::CHECK_INVALID, Pincodes::check( '6000', $served ) );
		$this->assertTrue( Pincodes::checker_visible( $served ) );
		$this->assertFalse( Pincodes::checker_visible( array() ), 'Empty setting: the checker is hidden' );
	}

	public function test_sign_up_refuses_unserved_pincodes_only_when_a_list_is_set(): void {
		$form   = array(
			'pz_full_name' => 'Arun Kumar',
			'email'        => 'arun.k@example.test',
			'pz_mobile'    => '91234 56789',
			'pz_pincode'   => '600001',
			'password'     => 'Banana-Leaf-2026',
			'pz_password2' => 'Banana-Leaf-2026',
			'pz_terms'     => '1',
		);
		$nobody = static fn( string $mobile ) => false;

		$this->assertSame( array(), Registration::errors( $form, $nobody ), 'No list: nothing blocked' );
		$this->assertSame( array(), Registration::errors( $form, $nobody, array() ) );
		$errors = Registration::errors( $form, $nobody, array( '600032' ) );
		$this->assertArrayHasKey( 'pz_pincode', $errors );
		$form['pz_pincode'] = '600032';
		$this->assertSame( array(), Registration::errors( $form, $nobody, array( '600032' ) ) );
	}
}
