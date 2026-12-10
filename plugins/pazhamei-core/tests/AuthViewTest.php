<?php
/**
 * Tests for AuthView: the Login | Register | Reset tabs of /sign-in (owner decision, 10 Dec 2026).
 *
 * @package Pazhamei
 */

namespace Pazhamei\Tests;

use Pazhamei\Domain\AuthView;
use PHPUnit\Framework\TestCase;

/**
 * Which view a request gets, the tab links, and which blocks show.
 */
final class AuthViewTest extends TestCase {

	private const PAGE = 'https://pazhamei.com/sign-in/';

	public function test_each_tab_link_opens_its_view(): void {
		$this->assertSame( AuthView::SIGN_IN, AuthView::from_request( false, false, array( 'view' => 'login' ), array() ) );
		$this->assertSame( AuthView::REGISTER, AuthView::from_request( false, false, array( 'view' => 'register' ), array() ) );
		$this->assertSame( AuthView::LOST_PASSWORD, AuthView::from_request( false, false, array( 'view' => 'reset' ), array() ) );
	}

	public function test_login_is_the_default_and_unknown_tabs_fall_back_to_it(): void {
		$this->assertSame( AuthView::SIGN_IN, AuthView::from_request( false, false, array(), array() ) );
		foreach ( array( 'resend', 'admin', '', 'REGISTER' ) as $tab ) {
			$this->assertSame( AuthView::SIGN_IN, AuthView::from_request( false, false, array( 'view' => $tab ), array() ), $tab );
		}
		$this->assertSame( AuthView::SIGN_IN, AuthView::from_request( false, false, array( 'view' => array( 'register' ) ), array() ), 'Not a string' );
	}

	public function test_a_form_sent_back_with_errors_stays_on_its_tab(): void {
		$this->assertSame( AuthView::REGISTER, AuthView::from_request( false, false, array(), array( 'register' => 'Register' ) ) );
		$this->assertSame( AuthView::LOST_PASSWORD, AuthView::from_request( false, false, array(), array( 'wc_reset_password' => 'true' ) ) );
		$this->assertSame( AuthView::SIGN_IN, AuthView::from_request( false, false, array( 'view' => 'register' ), array( 'login' => 'Sign in' ) ) );
	}

	public function test_reset_email_link_opens_the_reset_tab(): void {
		$this->assertSame( AuthView::LOST_PASSWORD, AuthView::from_request( false, true, array( 'show-reset-form' => 'true' ), array() ) );
		$this->assertSame( AuthView::LOST_PASSWORD, AuthView::from_request( false, true, array( 'view' => 'login' ), array() ) );
	}

	public function test_signed_in_customers_get_the_account_view(): void {
		$this->assertSame( AuthView::ACCOUNT, AuthView::from_request( true, false, array( 'view' => 'register' ), array() ) );
		$this->assertSame( AuthView::ACCOUNT, AuthView::from_request( true, true, array(), array() ) );
	}

	public function test_tab_urls(): void {
		$this->assertSame( self::PAGE . '?view=login', AuthView::url( 'login', self::PAGE ) );
		$this->assertSame( self::PAGE . '?view=register', AuthView::url( 'register', self::PAGE ) );
		$this->assertSame( self::PAGE . '?view=reset', AuthView::url( 'reset', self::PAGE ) );
		$this->assertSame( self::PAGE . '?view=login', AuthView::url( 'nonsense', self::PAGE ) );
		$this->assertSame( 'https://x.test/?page_id=9&view=reset', AuthView::url( 'reset', 'https://x.test/?page_id=9' ) );
	}

	public function test_three_tabs_in_order_with_one_current(): void {
		$tabs = AuthView::tabs( AuthView::REGISTER, self::PAGE );
		$this->assertSame( array( 'Login', 'Register', 'Reset' ), array_column( $tabs, 'label' ) );
		$this->assertSame( array( false, true, false ), array_column( $tabs, 'current' ) );
		$this->assertSame( self::PAGE . '?view=register', $tabs[1]['url'] );

		$this->assertSame( array( false, false, false ), array_column( AuthView::tabs( AuthView::ACCOUNT, self::PAGE ), 'current' ) );
	}

	public function test_tab_key_for_each_view(): void {
		$this->assertSame( 'login', AuthView::tab( AuthView::SIGN_IN ) );
		$this->assertSame( 'register', AuthView::tab( AuthView::REGISTER ) );
		$this->assertSame( 'reset', AuthView::tab( AuthView::LOST_PASSWORD ) );
		$this->assertSame( '', AuthView::tab( AuthView::ACCOUNT ) );
	}

	public function test_only_the_current_views_blocks_show(): void {
		$this->assertTrue( AuthView::block_shows( 'pz-auth__only--register', AuthView::REGISTER ) );
		$this->assertFalse( AuthView::block_shows( 'pz-auth__only--register', AuthView::SIGN_IN ) );
		$this->assertTrue( AuthView::block_shows( 'wp-block-heading pz-auth__only--lost-password', AuthView::LOST_PASSWORD ) );

		$panel = 'is-style-pz-auth-panel pz-auth__only--sign-in pz-auth__only--register pz-auth__only--lost-password';
		foreach ( array( AuthView::SIGN_IN, AuthView::REGISTER, AuthView::LOST_PASSWORD ) as $view ) {
			$this->assertTrue( AuthView::block_shows( $panel, $view ), $view );
		}
		$this->assertFalse( AuthView::block_shows( $panel, AuthView::ACCOUNT ), 'No panel on the account pages' );

		$this->assertTrue( AuthView::block_shows( 'is-style-pz-auth-card', AuthView::ACCOUNT ), 'Unmarked blocks always show' );
		$this->assertTrue( AuthView::block_shows( '', AuthView::REGISTER ) );
		$this->assertTrue( AuthView::block_shows( 'xpz-auth__only--register', AuthView::SIGN_IN ), 'Only whole class names count' );
	}
}
