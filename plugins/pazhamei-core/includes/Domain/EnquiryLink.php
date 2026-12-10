<?php
/**
 * EnquiryLink: which links open the enquiry popup, and with which plan.
 *
 * Owner decision (10 Dec 2026): every "Enquire" button opens an enquiry popup
 * on the same page with the plan pre-selected. The buttons stay ordinary links
 * to the About Us contact form (/about-us/?plan=<plan>#contact), so they still
 * work without JavaScript; the popup script recognises them by these rules.
 * A shareable link is any page with ?enquire=<plan>, e.g. /?enquire=6-day.
 *
 * The popup's script (assets/js/enquiry-popup.js) follows the same rules.
 *
 * Plain PHP, unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enquiry link rules.
 */
final class EnquiryLink {

	/** Query argument of a shareable "open the enquiry popup" link. */
	public const ARG = 'enquire';

	/** Path of the page with the full contact form (the no-JavaScript fallback). */
	public const ABOUT_PATH = '/about-us/';

	/**
	 * A plan from ?enquire= or ?plan=, if it is one the form offers; '' otherwise.
	 *
	 * @param mixed $value Raw query value.
	 */
	public static function plan( $value ): string {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		return Plans::is_enquiry_choice( $value ) ? $value : '';
	}

	/**
	 * Does this link open the popup? Links to the About Us contact section
	 * (with or without ?plan=) and to the old /enquire address do.
	 *
	 * @param string $href Link address (absolute or relative).
	 * @param string $home Site address, e.g. "https://pazhamei.com" ('' = any host).
	 * @return array{opens: bool, plan: string}
	 */
	public static function from_href( string $href, string $home = '' ): array {
		$none  = array( 'opens' => false, 'plan' => '' );
		$parts = parse_url( html_entity_decode( $href ) );
		if ( false === $parts ) {
			return $none;
		}
		if ( isset( $parts['host'] ) && '' !== $home ) {
			$home_host = (string) parse_url( $home, PHP_URL_HOST );
			if ( strtolower( $parts['host'] ) !== strtolower( $home_host ) ) {
				return $none; // Another site.
			}
		}
		$path  = '/' . trim( (string) ( $parts['path'] ?? '' ), '/' ) . '/';
		$query = array();
		parse_str( (string) ( $parts['query'] ?? '' ), $query );

		$to_contact = '/about-us/' === $path && 'contact' === ( $parts['fragment'] ?? '' );
		$to_old     = '/enquire/' === $path;
		if ( ! $to_contact && ! $to_old ) {
			return $none;
		}
		return array(
			'opens' => true,
			'plan'  => self::plan( $query['plan'] ?? '' ),
		);
	}

	/**
	 * The no-JavaScript address for a plan: the About Us contact form with the plan pre-selected.
	 *
	 * @param string $plan Plan slug ('' = none).
	 */
	public static function fallback( string $plan ): string {
		$plan = self::plan( $plan );
		return self::ABOUT_PATH . ( '' !== $plan ? '?plan=' . rawurlencode( $plan ) : '' ) . '#contact';
	}
}
