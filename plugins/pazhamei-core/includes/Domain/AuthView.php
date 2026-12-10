<?php
/**
 * AuthView: which view the sign-in page (/sign-in/) shows, and its tabs.
 *
 * One page, three tabs, each a plain link so it works without JavaScript and
 * can be shared:
 *   /sign-in/?view=login     Sign in (also the default)
 *   /sign-in/?view=register  Create an account
 *   /sign-in/?view=reset     Reset your password
 * Internally the views keep their older names (sign-in, register,
 * lost-password) plus "account" for WooCommerce's pages for signed-in
 * customers. The page shows only the active view's blocks.
 *
 * Plain PHP, unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

/**
 * Sign-in page views and tabs.
 */
final class AuthView {

	public const SIGN_IN       = 'sign-in';
	public const REGISTER      = 'register';
	public const LOST_PASSWORD = 'lost-password';
	public const ACCOUNT       = 'account';

	/** All views. */
	public const VIEWS = array( self::SIGN_IN, self::REGISTER, self::LOST_PASSWORD, self::ACCOUNT );

	/** The query argument the tabs use. */
	public const ARG = 'view';

	/** Tab key in the URL => view. "resend" opens Sign in with the Resend form open. */
	public const TABS = array(
		'login'    => self::SIGN_IN,
		'register' => self::REGISTER,
		'reset'    => self::LOST_PASSWORD,
	);

	/**
	 * The view for a request.
	 *
	 * @param bool                 $signed_in        Is someone signed in.
	 * @param bool                 $lost_password_ep Is this WooCommerce's lost-password endpoint (the reset email's link, "link sent").
	 * @param array<string, mixed> $get              Query arguments.
	 * @param array<string, mixed> $post             Posted fields.
	 */
	public static function from_request( bool $signed_in, bool $lost_password_ep, array $get, array $post ): string {
		if ( $signed_in ) {
			return self::ACCOUNT;
		}
		if ( $lost_password_ep ) {
			return self::LOST_PASSWORD;
		}
		// A form sent back with errors stays on its own tab.
		if ( isset( $post['register'] ) ) {
			return self::REGISTER;
		}
		if ( isset( $post['wc_reset_password'] ) ) {
			return self::LOST_PASSWORD;
		}
		if ( isset( $post['login'] ) ) {
			return self::SIGN_IN;
		}
		$tab = isset( $get[ self::ARG ] ) && is_string( $get[ self::ARG ] ) ? $get[ self::ARG ] : '';
		return self::TABS[ $tab ] ?? self::SIGN_IN;
	}

	/**
	 * The tab key ("login", "register", "reset") for a view, or '' for the account view.
	 *
	 * @param string $view View.
	 */
	public static function tab( string $view ): string {
		$key = array_search( $view, self::TABS, true );
		return false === $key ? '' : (string) $key;
	}

	/**
	 * The address of a tab.
	 *
	 * @param string $tab      Tab key.
	 * @param string $page_url The sign-in page address, e.g. https://pazhamei.com/sign-in/.
	 */
	public static function url( string $tab, string $page_url ): string {
		if ( ! isset( self::TABS[ $tab ] ) ) {
			$tab = 'login';
		}
		return $page_url . ( false === strpos( $page_url, '?' ) ? '?' : '&' ) . self::ARG . '=' . $tab;
	}

	/**
	 * The three tabs, in order, with which one is current.
	 *
	 * @param string $view     Current view.
	 * @param string $page_url The sign-in page address.
	 * @return array<int, array{tab: string, label: string, url: string, current: bool}>
	 */
	public static function tabs( string $view, string $page_url ): array {
		$labels = array(
			'login'    => 'Login',
			'register' => 'Register',
			'reset'    => 'Reset',
		);
		$out    = array();
		foreach ( $labels as $tab => $label ) {
			$out[] = array(
				'tab'     => $tab,
				'label'   => $label,
				'url'     => self::url( $tab, $page_url ),
				'current' => self::TABS[ $tab ] === $view,
			);
		}
		return $out;
	}

	/**
	 * Should a block with these CSS classes show in this view?
	 * A block marked pz-auth__only-<view> shows only in that view
	 * (several may be listed); unmarked blocks always show.
	 *
	 * @param string $class_names The block's class names.
	 * @param string $view        Current view.
	 */
	public static function block_shows( string $class_names, string $view ): bool {
		if ( ! preg_match_all( '/(?:^|\s)pz-auth__only-(sign-in|register|lost-password|account)(?=\s|$)/', $class_names, $m ) ) {
			return true;
		}
		return in_array( $view, $m[1], true );
	}
}
