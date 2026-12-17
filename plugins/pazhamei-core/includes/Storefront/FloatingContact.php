<?php
/**
 * FloatingContact: the round WhatsApp button at the bottom right of storefront pages.
 *
 * It opens a wa.me chat with a short message already typed. It is shown only
 * on storefront pages (not the customer, kitchen or admin portals) and only
 * when the "WhatsApp number" setting is filled in. This class also loads the
 * small storefront stylesheet (assets/css/storefront.css) on every front-end
 * page, because the veg / non-veg marks and the footer contact use it too.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Storefront;

use Pazhamei\Access\PagePortal;
use Pazhamei\Access\Portals;
use Pazhamei\Domain\SiteInfo;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Floating WhatsApp button.
 */
final class FloatingContact {

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'styles' ) );
		add_filter( 'render_block_core/template-part', array( self::class, 'after_footer' ), 11, 2 );
	}

	/**
	 * The storefront stylesheet, on every front-end page.
	 */
	public static function styles(): void {
		wp_enqueue_style( 'pz-storefront' );
	}

	/**
	 * Print the button right after the footer template part.
	 *
	 * @param string               $html  Template part HTML.
	 * @param array<string, mixed> $block Parsed block.
	 */
	public static function after_footer( $html, $block ) {
		if ( 'footer' !== ( $block['attrs']['slug'] ?? '' ) || is_admin() || Portals::STOREFRONT !== PagePortal::current() ) {
			return $html;
		}
		$href = SiteInfo::whatsapp_href( Settings::site( 'whatsapp' ), Settings::site( 'whatsapp_message' ) );
		if ( '' === $href ) {
			return $html;
		}
		return $html . '<a class="pz-whatsapp-float" href="' . esc_url( $href ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr__( 'Chat with the kitchen on WhatsApp (opens in a new tab)', 'pazhamei-core' ) . '">' . Icons::svg( 'whatsapp', 30 ) . '</a>';
	}
}
